#!/usr/bin/env python3
"""Upload files or folders to the Takshila S3 bucket and print the public URL of each file.

Works on macOS, Linux and Windows (Python 3.9+).
Install dependencies once: pip install -r requirements.txt   (Windows: py -m pip install -r requirements.txt)

Files land under cms/ui-assets/<dest>/ (the same place as the gem images, cms/ui-assets/gems/v1).
A folder keeps its sub-folder structure; a single file keeps its name.

Usage:
  python3 upload_assets.py ./diamonds --dest gems/v2
  python3 upload_assets.py banner.webp logo.svg --dest homepage/2026-12
  py upload_assets.py C:\\Users\\me\\Pictures\\gems --dest gems/v2          (Windows)
  python3 upload_assets.py ./diamonds --dest gems/v2 --dry-run

Credentials: AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET and AWS_DEFAULT_REGION, read from the
environment or from --env-file (defaults to ai-takshila/.env when it exists). URLs use BUNNY_CDN_URL when
BUNNY_CDN_ENABLED=true, otherwise the plain S3 URL.

Objects are cached by the CDN for a year, so an existing file with the same key is never overwritten:
same size = skipped (its URL is still listed), different size = reported as a conflict. Upload changed
files to a new --dest (e.g. gems/v3), or pass --force to overwrite anyway.
A CSV of every file and URL is written next to where you run the script (see --out).
"""
from __future__ import annotations

import argparse
import csv
import json
import mimetypes
import os
import sys
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime
from pathlib import Path, PurePosixPath
from urllib.parse import quote

try:
    import boto3
    from botocore.exceptions import BotoCoreError, ClientError
except ImportError:
    sys.exit('Missing boto3. Run: pip install -r requirements.txt')

SCRIPT_DIR = Path(__file__).resolve().parent
DEFAULT_ENV_FILE = SCRIPT_DIR.parent.parent / '.env'
# cms/ is the prefix the bucket policy makes publicly readable.
PUBLIC_PREFIX = 'cms/'
DEFAULT_PREFIX = 'cms/ui-assets'
CACHE_CONTROL = 'public, max-age=31536000, immutable'
IGNORED_NAMES = {'.ds_store', 'thumbs.db', 'desktop.ini'}
# Windows' mimetypes registry often lacks these.
CONTENT_TYPES = {
    '.webp': 'image/webp',
    '.avif': 'image/avif',
    '.svg': 'image/svg+xml',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.gif': 'image/gif',
    '.ico': 'image/x-icon',
    '.mp4': 'video/mp4',
    '.webm': 'video/webm',
    '.glb': 'model/gltf-binary',
    '.gltf': 'model/gltf+json',
    '.hdr': 'image/vnd.radiance',
    '.json': 'application/json',
    '.pdf': 'application/pdf',
    '.woff2': 'font/woff2',
}


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description='Upload files/folders to S3 under cms/ui-assets/<dest>/ and print their URLs.',
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog=__doc__,
    )
    parser.add_argument('paths', nargs='+', help='Files and/or folders to upload (folders are uploaded recursively).')
    parser.add_argument('--dest', required=True,
                        help='Folder under the prefix, e.g. gems/v2 -> cms/ui-assets/gems/v2/...')
    parser.add_argument('--prefix', default=DEFAULT_PREFIX,
                        help='Key prefix, must start with cms/ (default: %(default)s)')
    parser.add_argument('--env-file', type=Path,
                        default=DEFAULT_ENV_FILE if DEFAULT_ENV_FILE.is_file() else None,
                        help='.env file with the AWS_* / BUNNY_* keys (default: ai-takshila/.env if present)')
    parser.add_argument('--base-url', help='Public URL base to print instead of the CDN/S3 default.')
    parser.add_argument('--out', type=Path,
                        help='CSV report path (default: s3-upload-<timestamp>.csv in the current folder)')
    parser.add_argument('--json', action='store_true', help='Print the results as JSON instead of a list.')
    parser.add_argument('--dry-run', action='store_true', help='Show what would be uploaded, upload nothing.')
    parser.add_argument('--force', action='store_true', help='Overwrite existing objects that differ.')
    parser.add_argument('--workers', type=int, default=8, help='Parallel uploads (default: %(default)s)')
    return parser.parse_args()


def load_env_file(path: Path) -> None:
    """Fill os.environ from a KEY=VALUE file without overriding variables that are already set."""
    for raw in path.read_text(encoding='utf-8').splitlines():
        line = raw.strip()
        if not line or line.startswith('#') or '=' not in line:
            continue
        key, value = line.split('=', 1)
        key = key.strip().removeprefix('export ').strip()
        value = value.strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in '"\'':
            value = value[1:-1]
        os.environ.setdefault(key, value)


def clean_key_part(value: str, label: str) -> str:
    parts = [p for p in value.replace('\\', '/').split('/') if p not in ('', '.')]
    if any(p == '..' for p in parts):
        sys.exit(f'{label} must not contain "..": {value}')
    return '/'.join(parts)


def collect_files(paths: list[str]) -> list[tuple[Path, str]]:
    """Return (local file, key relative to the destination) pairs."""
    files: list[tuple[Path, str]] = []
    for raw in paths:
        path = Path(raw).expanduser()
        if path.is_file():
            files.append((path, path.name))
        elif path.is_dir():
            for file in sorted(path.rglob('*')):
                if not file.is_file():
                    continue
                relative = file.relative_to(path)
                if any(part.startswith('.') for part in relative.parts) or file.name.lower() in IGNORED_NAMES:
                    continue
                files.append((file, PurePosixPath(*relative.parts).as_posix()))
        else:
            sys.exit(f'Not found: {raw}')

    seen: dict[str, Path] = {}
    for file, relative in files:
        if relative in seen:
            sys.exit(f'Two files would upload to the same name "{relative}":\n  {seen[relative]}\n  {file}')
        seen[relative] = file
    return files


def content_type(file: Path) -> str:
    return (CONTENT_TYPES.get(file.suffix.lower())
            or mimetypes.guess_type(file.name)[0]
            or 'application/octet-stream')


def public_base_url(args: argparse.Namespace, bucket: str, region: str) -> str:
    if args.base_url:
        return args.base_url.rstrip('/')
    cdn_url = os.environ.get('BUNNY_CDN_URL', '').strip()
    if os.environ.get('BUNNY_CDN_ENABLED', '').strip().lower() in ('1', 'true', 'yes') and cdn_url:
        return cdn_url.rstrip('/')
    return f'https://{bucket}.s3.{region}.amazonaws.com'


def remote_size(client, bucket: str, key: str) -> int | None:
    try:
        return client.head_object(Bucket=bucket, Key=key)['ContentLength']
    except ClientError as error:
        if error.response.get('Error', {}).get('Code') in ('404', 'NoSuchKey', 'NotFound'):
            return None
        raise


def upload_one(client, bucket: str, base_url: str, file: Path, key: str, args: argparse.Namespace) -> dict:
    result = {'file': str(file), 'key': key, 'url': f'{base_url}/{quote(key)}', 'status': '', 'error': ''}
    try:
        size = file.stat().st_size
        existing = remote_size(client, bucket, key)
        if existing is not None and not args.force:
            if existing == size:
                result['status'] = 'unchanged'
            else:
                result['status'] = 'conflict'
                result['error'] = 'A different file already exists at this key (use a new --dest or --force).'
            return result
        if args.dry_run:
            result['status'] = 'would-upload'
            return result
        client.upload_file(
            str(file), bucket, key,
            ExtraArgs={'ContentType': content_type(file), 'CacheControl': CACHE_CONTROL},
        )
        result['status'] = 'uploaded'
    except (ClientError, BotoCoreError, OSError) as error:
        result['status'] = 'failed'
        result['error'] = str(error)
    return result


def write_report(path: Path, results: list[dict]) -> None:
    with path.open('w', newline='', encoding='utf-8') as handle:
        writer = csv.DictWriter(handle, fieldnames=['file', 'key', 'url', 'status', 'error'])
        writer.writeheader()
        writer.writerows(results)


def main() -> int:
    args = parse_args()
    if args.env_file:
        if not args.env_file.is_file():
            sys.exit(f'--env-file not found: {args.env_file}')
        load_env_file(args.env_file)

    prefix = clean_key_part(args.prefix, '--prefix')
    if not (prefix + '/').startswith(PUBLIC_PREFIX):
        sys.exit(f'--prefix must start with {PUBLIC_PREFIX} (only that part of the bucket is public).')
    dest = clean_key_part(args.dest, '--dest')
    if not dest:
        sys.exit('--dest must not be empty.')

    bucket = os.environ.get('AWS_BUCKET', '').strip()
    region = (os.environ.get('AWS_DEFAULT_REGION') or os.environ.get('AWS_REGION') or '').strip()
    if not bucket or not region:
        sys.exit('Set AWS_BUCKET and AWS_DEFAULT_REGION (environment or --env-file).')

    files = collect_files(args.paths)
    if not files:
        sys.exit('No files to upload.')

    key_prefix = f'{prefix}/{dest}'
    base_url = public_base_url(args, bucket, region)
    client = boto3.client('s3', region_name=region)
    print(f'{"Checking" if args.dry_run else "Uploading"} {len(files)} file(s) to s3://{bucket}/{key_prefix}/',
          file=sys.stderr)

    with ThreadPoolExecutor(max_workers=max(1, args.workers)) as pool:
        results = list(pool.map(
            lambda item: upload_one(client, bucket, base_url, item[0], f'{key_prefix}/{item[1]}', args),
            files,
        ))

    out = args.out or Path(f's3-upload-{datetime.now().strftime("%Y%m%d-%H%M%S")}.csv')
    write_report(out, results)

    if args.json:
        print(json.dumps(results, indent=2))
    else:
        for result in results:
            line = f'[{result["status"]}] {result["url"]}'
            if result['error']:
                line += f'\n    {result["file"]}: {result["error"]}'
            print(line)

    counts: dict[str, int] = {}
    for result in results:
        counts[result['status']] = counts.get(result['status'], 0) + 1
    summary = ', '.join(f'{status} {count}' for status, count in sorted(counts.items()))
    print(f'\n{summary}\nReport: {out.resolve()}', file=sys.stderr)
    return 1 if counts.get('failed') or counts.get('conflict') else 0


if __name__ == '__main__':
    sys.exit(main())
