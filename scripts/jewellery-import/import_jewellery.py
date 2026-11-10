#!/usr/bin/env python3
"""Bulk-create jewellery products (with images) from a CSV file via the ai-takshila API.

Sample CSV: jewellery_bulk_import_sample.csv (same folder as this script).
Install dependencies: pip install -r requirements.txt

Usage:
  python3 import_jewellery.py products.csv --email you@example.com
  python3 import_jewellery.py products.csv --token <sanctum-token> --base-url https://development.takshila.cloud/api/v1
  python3 import_jewellery.py products.csv --dry-run

Pricing is always calculated by the platform (POST /calculate/price) — the CSV never carries a price.
Image files named in each row's image_filename column must live in the same folder as the CSV.
"""
from __future__ import annotations

import argparse
import csv
import getpass
import mimetypes
import os
import sys
from pathlib import Path
from typing import Any

import requests

JEWELLERY_TYPES = ['ring', 'earrings', 'necklace', 'pendant', 'bracelet', 'cufflinks', 'anklet', 'brooch', 'charm']
METAL_TYPES = ['gold', 'silver']
STONE_TYPES = ['diamond', 'moissanite']
GOLD_KARATS = ['10K', '14K', '18K']
GOLD_TYPES = ['rose', 'yellow', 'white']
QUALITIES = ['good', 'premium', 'excellent']
# Jewellery types priced by a physical chain/strap length rather than just weight.
LENGTH_REQUIRED_TYPES = ['necklace', 'bracelet', 'anklet']
IMAGE_EXTENSIONS = {'.jpg', '.jpeg', '.png', '.gif', '.webp'}
MAX_IMAGE_BYTES = 10 * 1024 * 1024  # mirrors the API's product_media image size cap

REQUIRED_COLUMNS = ['jewellery_type', 'name', 'description', 'metal_type', 'stone_type', 'carats', 'image_filename']

REQUEST_TIMEOUT = 60


class RowError(Exception):
    """Raised for a single row's API failure; caught per-row so the batch keeps going."""


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description='Bulk-create jewellery products from a CSV file.',
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog=__doc__,
    )
    parser.add_argument('csv', help='Path to the CSV file. Image files listed in it must sit in this same folder.')
    parser.add_argument(
        '--base-url',
        default=os.environ.get('TAKSHILA_API_BASE_URL', 'http://127.0.0.1:8000/api/v1'),
        help='API base URL (default: %(default)s, or $TAKSHILA_API_BASE_URL)',
    )
    parser.add_argument('--token', default=os.environ.get('TAKSHILA_API_TOKEN'),
                         help='Sanctum bearer token (or set $TAKSHILA_API_TOKEN). Skips --email login.')
    parser.add_argument('--email', help='Artisan account email — you will be prompted for the password.')
    parser.add_argument('--dry-run', action='store_true',
                         help='Validate rows and price them, but create nothing (no login required).')
    parser.add_argument('--skip-invalid', action='store_true',
                         help='Skip rows that fail validation instead of aborting the whole import.')
    return parser.parse_args()


def numeric(value: str) -> float | None:
    value = value.strip()
    if value == '':
        return None
    try:
        return float(value)
    except ValueError:
        return None


def validate_image_file(image_dir: Path, filename: str) -> list[str]:
    path = image_dir / filename
    if not path.is_file():
        return [f"Image '{filename}' was not found next to the CSV (expected at {path})."]

    errors = []
    if path.suffix.lower() not in IMAGE_EXTENSIONS:
        errors.append(
            f"Image '{filename}' has an unsupported extension. Allowed: {', '.join(sorted(IMAGE_EXTENSIONS))}"
        )
    if path.stat().st_size > MAX_IMAGE_BYTES:
        errors.append(f"Image '{filename}' is larger than 10MB.")
    return errors


def validate_row(row: dict[str, str], image_dir: Path) -> tuple[dict[str, Any], list[str]]:
    errors: list[str] = []

    def get(key: str) -> str:
        return (row.get(key) or '').strip()

    jewellery_type = get('jewellery_type').lower()
    if jewellery_type == '':
        errors.append('jewellery_type is required.')
    elif jewellery_type not in JEWELLERY_TYPES:
        errors.append(f"jewellery_type '{jewellery_type}' is invalid. Allowed: {', '.join(JEWELLERY_TYPES)}")

    name = get('name')
    if name == '':
        errors.append('name is required.')
    elif len(name) > 255:
        errors.append('name must be 255 characters or fewer.')

    description = get('description')
    if description == '':
        errors.append('description is required.')
    elif len(description) > 5000:
        errors.append('description must be 5000 characters or fewer.')

    metal_type = get('metal_type').lower()
    if metal_type not in METAL_TYPES:
        errors.append(f"metal_type '{metal_type}' is invalid. Allowed: {', '.join(METAL_TYPES)}")

    stone_type = get('stone_type').lower()
    if stone_type not in STONE_TYPES:
        errors.append(f"stone_type '{stone_type}' is invalid. Allowed: {', '.join(STONE_TYPES)}")

    gold_karat = get('gold_karat').upper()
    gold_type = get('gold_type').lower()
    if metal_type == 'gold':
        if gold_karat not in GOLD_KARATS:
            errors.append(f"gold_karat is required when metal_type=gold. Allowed: {', '.join(GOLD_KARATS)}")
        if gold_type not in GOLD_TYPES:
            errors.append(f"gold_type is required when metal_type=gold. Allowed: {', '.join(GOLD_TYPES)}")

    quality = get('quality').lower()
    if stone_type == 'diamond' and quality not in QUALITIES:
        errors.append(f"quality is required when stone_type=diamond. Allowed: {', '.join(QUALITIES)}")

    carats = numeric(get('carats'))
    if carats is None or carats <= 0:
        errors.append('carats must be a positive number.')

    ring_size = None
    weight_grams = None
    if jewellery_type == 'ring':
        ring_size = numeric(get('ring_size'))
        if ring_size is None or ring_size <= 0:
            errors.append('ring_size is required (and must be positive) when jewellery_type=ring.')
    elif jewellery_type != '':
        weight_grams = numeric(get('weight_grams'))
        if weight_grams is None or weight_grams <= 0:
            errors.append('weight_grams is required (and must be positive) when jewellery_type is not ring.')

    length_inches = None
    if jewellery_type in LENGTH_REQUIRED_TYPES:
        length_inches = numeric(get('length_inches'))
        if length_inches is None or length_inches <= 0:
            errors.append(f'length_inches is required (and must be positive) for jewellery_type={jewellery_type}.')

    image_filenames = [f.strip() for f in get('image_filename').split('|') if f.strip() != '']
    if not image_filenames:
        errors.append('image_filename is required (use | to separate multiple files).')
    else:
        for filename in image_filenames:
            errors.extend(validate_image_file(image_dir, filename))

    if errors:
        return {}, errors

    normalized: dict[str, Any] = {
        'jewellery_type': jewellery_type,
        'name': name,
        'description': description,
        'metal_type': metal_type,
        'stone_type': stone_type,
        'gold_karat': gold_karat if metal_type == 'gold' else None,
        'gold_type': gold_type if metal_type == 'gold' else None,
        'quality': quality if stone_type == 'diamond' else None,
        'carats': carats,
        'ring_size': ring_size,
        'weight_grams': weight_grams,
        'length_inches': length_inches,
        'image_paths': [image_dir / f for f in image_filenames],
    }
    return normalized, []


def read_csv(path: Path) -> list[tuple[int, dict[str, str]]] | None:
    with path.open(newline='', encoding='utf-8-sig') as fh:
        reader = csv.DictReader(fh)
        if not reader.fieldnames:
            print('CSV file is empty.', file=sys.stderr)
            return None

        header = [h.strip().lower() for h in reader.fieldnames]
        missing = [c for c in REQUIRED_COLUMNS if c not in header]
        if missing:
            print(f"CSV is missing required column(s): {', '.join(missing)}", file=sys.stderr)
            return None

        rows = []
        for line_number, raw_row in enumerate(reader, start=2):  # header occupies line 1
            normalized_row = {(k or '').strip().lower(): (v or '').strip() for k, v in raw_row.items() if k}
            if all(v == '' for v in normalized_row.values()):
                continue
            rows.append((line_number, normalized_row))

        return rows


def print_row_errors(row_errors: dict[int, list[str]]) -> None:
    print(f'\n{len(row_errors)} row(s) failed validation:')
    for line_number, errors in row_errors.items():
        print(f'  Line {line_number}:')
        for error in errors:
            print(f'    - {error}')


def api_call(session: requests.Session, method: str, url: str, *, fatal: bool, **kwargs: Any) -> dict[str, Any]:
    try:
        resp = session.request(method, url, timeout=REQUEST_TIMEOUT, **kwargs)
    except requests.RequestException as exc:
        message = f'Network error calling {url}: {exc}'
        if fatal:
            raise SystemExit(message) from exc
        raise RowError(message) from exc

    try:
        data = resp.json() if resp.content else {}
    except ValueError:
        data = {}

    if resp.status_code >= 400 or not data.get('success', resp.ok):
        message = data.get('message') or resp.text[:300] or f'HTTP {resp.status_code}'
        errors = data.get('errors')
        if errors:
            details = '; '.join(f"{k}: {', '.join(v) if isinstance(v, list) else v}" for k, v in errors.items())
            message = f'{message} — {details}'
        full_message = f'{message} (HTTP {resp.status_code})'
        if fatal:
            raise SystemExit(full_message)
        raise RowError(full_message)

    return data


def login(session: requests.Session, base_url: str, email: str, password: str) -> str:
    data = api_call(session, 'POST', f'{base_url}/artisan/login', fatal=True, json={'email': email, 'password': password})
    return data['data']['access_token']


def fetch_jewellery_category_map(session: requests.Session, base_url: str) -> dict[str, int]:
    data = api_call(session, 'GET', f'{base_url}/categories', fatal=True, params={'jewellery_types': 1})
    return {c['slug']: c['id'] for c in data['data']['categories']}


def calculate_price(session: requests.Session, base_url: str, row: dict[str, Any]) -> float:
    payload: dict[str, Any] = {
        'metalType': row['metal_type'],
        'stoneType': row['stone_type'],
        'totalCaratWeight': row['carats'],
    }
    if row['gold_karat']:
        payload['goldKarat'] = row['gold_karat']
    if row['gold_type']:
        payload['goldType'] = row['gold_type']
    if row['quality']:
        payload['quality'] = row['quality']
    if row['jewellery_type'] == 'ring':
        payload['ringSize'] = row['ring_size']
    else:
        payload['weight'] = row['weight_grams']

    data = api_call(session, 'POST', f'{base_url}/calculate/price', fatal=False, json=payload)
    return float(data['data']['totalPriceWithRoyalties'])


def create_product(
    session: requests.Session, base_url: str, category_id: int, row: dict[str, Any], price: float
) -> dict[str, Any]:
    fields: dict[str, Any] = {
        'name': row['name'],
        'description': row['description'],
        'price': f'{price:.2f}',
        'category_id': str(category_id),
        'metalType': row['metal_type'],
        'stoneType': row['stone_type'],
        'centerStoneCarat': str(row['carats']),
        'product_media_input': 'image',
    }
    if row['gold_karat']:
        fields['goldKarat'] = row['gold_karat']
    if row['gold_type']:
        fields['goldType'] = row['gold_type']
    if row['quality']:
        fields['quality'] = row['quality']
    if row['jewellery_type'] == 'ring':
        fields['ringSize'] = str(row['ring_size'])
    else:
        fields['weight'] = str(row['weight_grams'])
    if row['length_inches'] is not None:
        fields['lengthInches'] = str(row['length_inches'])

    opened_files = [path.open('rb') for path in row['image_paths']]
    try:
        files = [
            ('product_media[]', (path.name, fh, mimetypes.guess_type(path.name)[0] or 'application/octet-stream'))
            for path, fh in zip(row['image_paths'], opened_files)
        ]
        data = api_call(
            session, 'POST', f'{base_url}/artisan/products/jewellery', fatal=False, data=fields, files=files
        )
    finally:
        for fh in opened_files:
            fh.close()

    return data['data']['product']


def main() -> int:
    args = parse_args()

    csv_path = Path(args.csv).expanduser().resolve()
    if not csv_path.is_file():
        print(f'CSV file not found: {csv_path}', file=sys.stderr)
        return 1

    rows = read_csv(csv_path)
    if rows is None:
        return 1
    if not rows:
        print('CSV file has no data rows.')
        return 0

    image_dir = csv_path.parent
    valid_rows: list[tuple[int, dict[str, Any]]] = []
    row_errors: dict[int, list[str]] = {}

    for line_number, raw_row in rows:
        normalized, errors = validate_row(raw_row, image_dir)
        if errors:
            row_errors[line_number] = errors
        else:
            valid_rows.append((line_number, normalized))

    if row_errors:
        print_row_errors(row_errors)
        if not args.skip_invalid:
            print('\nAborting: fix the errors above, or re-run with --skip-invalid to import only the valid rows.',
                  file=sys.stderr)
            return 1
        print(f'\n{len(row_errors)} row(s) will be skipped.')

    if not valid_rows:
        print('No valid rows to import.', file=sys.stderr)
        return 1

    if not args.dry_run and not args.token and not args.email:
        print('Provide --token (or $TAKSHILA_API_TOKEN) or --email to log in (required unless --dry-run).',
              file=sys.stderr)
        return 1

    session = requests.Session()

    category_map = fetch_jewellery_category_map(session, args.base_url)
    missing_categories = sorted({
        row['jewellery_type'] for _, row in valid_rows if row['jewellery_type'] not in category_map
    })
    if missing_categories:
        print(f"No active category found for: {', '.join(missing_categories)}", file=sys.stderr)
        return 1

    token = args.token
    if not token and args.email:
        password = getpass.getpass(f'Password for {args.email}: ')
        token = login(session, args.base_url, args.email, password)
    if token:
        session.headers['Authorization'] = f'Bearer {token}'

    label = '[DRY RUN] ' if args.dry_run else ''
    print(f'\n{label}Validated {len(valid_rows)} row(s). Starting import...')

    created = 0
    failed = 0

    for line_number, row in valid_rows:
        row_label = f'line {line_number} ({row["name"]})'
        try:
            price = calculate_price(session, args.base_url, row)
        except RowError as exc:
            failed += 1
            print(f'  Failed on {row_label}: {exc}', file=sys.stderr)
            continue

        if args.dry_run:
            print(f'  [DRY RUN] Would create: {row_label} at price {price:.2f}')
            created += 1
            continue

        try:
            category_id = category_map[row['jewellery_type']]
            product = create_product(session, args.base_url, category_id, row, price)
            print(f"  Created product #{product.get('id')} from {row_label} at price {price:.2f}")
            created += 1
        except RowError as exc:
            failed += 1
            print(f'  Failed on {row_label}: {exc}', file=sys.stderr)

    print(f'\nDone. Created: {created}, Failed: {failed}, Skipped: {len(row_errors)}')
    return 1 if failed > 0 else 0


if __name__ == '__main__':
    sys.exit(main())
