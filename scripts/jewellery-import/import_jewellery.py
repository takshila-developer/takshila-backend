#!/usr/bin/env python3
"""Bulk-create jewellery products (with images) from a CSV file via the ai-takshila API.

Sample CSV: jewellery_bulk_import_sample.csv (same folder as this script).
Install dependencies: pip install -r requirements.txt

Usage:
  export TAKSHILA_IMPORT_KEY=<PRODUCT_IMPORT_KEY from the server .env>
  python3 import_jewellery.py products.csv --email owner@example.com --base-url https://development.takshila.cloud/api/v1
  python3 import_jewellery.py test-import.csv --email anjith.c@takshila.co --base-url https://development.takshila.cloud/api/v1
  python3 import_jewellery.py products.csv --dry-run

Products are created like Design Studio designs shared to the community (co-fabricated, published), owned by
the --email user, who does not need to be an artisan.
Pricing is always calculated by the platform — the CSV never carries a price.
Image files named in each row's image_filename column must live in the same folder as the CSV.
Optional tag column: platform tag names separated by commas (quote the cell, e.g. "Solitaire, For Her") or |.
Tags missing on the platform are created in the Platform category, then assigned to the row's new product.
Empty cells are filled from DEFAULTS / DEFAULT_LENGTH_INCHES below, and the filled values are listed before import.
Stones the platform doesn't support (ruby, emerald, garnet..., or sapphire/moissanite on platinum) are listed as
diamond. An empty stone_type means a plain-metal piece (no stone).
"""
from __future__ import annotations

import argparse
import csv
import mimetypes
import os
import re
import sys
from collections import Counter
from pathlib import Path
from typing import Any

import requests

JEWELLERY_TYPES = ['ring', 'earrings', 'necklace', 'pendant', 'bracelet', 'cufflinks', 'anklet', 'brooch', 'charm']
METAL_TYPES = ['gold', 'silver', 'platinum']
# 'none' is a plain-metal piece such as a band, signet or locket.
STONE_TYPES = ['diamond', 'moissanite', 'sapphire', 'none']
# Stones priced on the good/premium/excellent quality ladder.
QUALITY_STONES = ['diamond', 'sapphire']
PLATINUM_STONES = ['diamond', 'none']
REPLACEMENT_STONE = 'diamond'
GOLD_KARATS = ['10K', '14K', '18K']
GOLD_TYPES = ['rose', 'yellow', 'white']
QUALITIES = ['good', 'premium', 'excellent']
PLATFORM_TAG_CATEGORY = 'Platform'
# Used when a CSV cell is empty; graded fields get their top grade.
DEFAULTS: dict[str, Any] = {
    'stone_type': 'none',
    'gold_karat': '18K',
    'gold_type': 'yellow',
    'quality': 'excellent',
    'carats': 1.0,
    'ring_size': 3.0,
    'weight_grams': 5.0,  # top of the 1.5-5 g range buyers can pick on the product page
}
# Chain/strap length for the types sized by length (the product page defaults).
DEFAULT_LENGTH_INCHES = {'necklace': 18.0, 'bracelet': 7.0, 'anklet': 9.0}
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
    parser.add_argument('--email', help='Email of the user who will own every imported product.')
    parser.add_argument('--import-key', default=os.environ.get('TAKSHILA_IMPORT_KEY'),
                         help="The server's PRODUCT_IMPORT_KEY (or set $TAKSHILA_IMPORT_KEY).")
    parser.add_argument('--dry-run', action='store_true',
                         help='Validate rows and price them, but create nothing (no email or key needed).')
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
    filled: dict[str, Any] = {}

    def get(key: str) -> str:
        return (row.get(key) or '').strip()

    def choice(key: str, allowed: list[str]) -> str:
        value = get(key)
        if value == '':
            filled[key] = DEFAULTS[key]
            return DEFAULTS[key]
        for option in allowed:
            if option.lower() == value.lower():
                return option
        errors.append(f"{key} '{value}' is invalid. Allowed: {', '.join(allowed)}")
        return value

    def positive_number(key: str, default: float) -> float | None:
        if get(key) == '':
            filled[key] = default
            return default
        value = numeric(get(key))
        if value is None or value <= 0:
            errors.append(f'{key} must be a positive number.')
        return value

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

    replaced_stone = None
    stone_type = get('stone_type').lower()
    if stone_type == '':
        stone_type = filled['stone_type'] = DEFAULTS['stone_type']
    elif stone_type not in STONE_TYPES or (metal_type == 'platinum' and stone_type not in PLATINUM_STONES):
        replaced_stone, stone_type = stone_type, REPLACEMENT_STONE

    gold_karat = gold_type = None
    if metal_type == 'gold':
        gold_karat = choice('gold_karat', GOLD_KARATS)
        gold_type = choice('gold_type', GOLD_TYPES)

    quality = choice('quality', QUALITIES) if stone_type in QUALITY_STONES else None
    carats = positive_number('carats', DEFAULTS['carats']) if stone_type != 'none' else 0.0

    ring_size = None
    weight_grams = None
    if jewellery_type == 'ring':
        ring_size = positive_number('ring_size', DEFAULTS['ring_size'])
    elif jewellery_type != '':
        weight_grams = positive_number('weight_grams', DEFAULTS['weight_grams'])

    length_inches = None
    if jewellery_type in DEFAULT_LENGTH_INCHES:
        length_inches = positive_number('length_inches', DEFAULT_LENGTH_INCHES[jewellery_type])

    image_filenames = [f.strip() for f in get('image_filename').split('|') if f.strip() != '']
    if not image_filenames:
        errors.append('image_filename is required (use | to separate multiple files).')
    else:
        for filename in image_filenames:
            errors.extend(validate_image_file(image_dir, filename))

    tags: dict[str, str] = {}
    for tag in re.split(r'[,|]', get('tag') or get('tags')):
        tag = ' '.join(tag.split())
        if tag == '':
            continue
        if len(tag) > 255:
            errors.append('Each tag must be 255 characters or fewer.')
        elif not any(ch.isalnum() for ch in tag):
            # The platform builds tag slugs from letters and digits only.
            errors.append(f"Tag '{tag}' needs at least one letter or number.")
        else:
            tags.setdefault(tag.casefold(), tag)

    if errors:
        return {}, errors

    normalized: dict[str, Any] = {
        'jewellery_type': jewellery_type,
        'name': name,
        'description': description,
        'metal_type': metal_type,
        'stone_type': stone_type,
        'gold_karat': gold_karat,
        'gold_type': gold_type,
        'quality': quality,
        'carats': carats,
        'ring_size': ring_size,
        'weight_grams': weight_grams,
        'length_inches': length_inches,
        'image_paths': [image_dir / f for f in image_filenames],
        'tags': list(tags.values()),
        'filled': filled,
        'replaced_stone': replaced_stone,
    }
    return normalized, []


def read_csv(path: Path) -> list[tuple[int, dict[str, str]]] | None:
    with path.open(newline='', encoding='utf-8-sig') as fh:
        reader = csv.DictReader(fh, skipinitialspace=True)
        if not reader.fieldnames:
            print('CSV file is empty.', file=sys.stderr)
            return None

        header = [h.strip().lower() for h in reader.fieldnames]
        missing = [c for c in REQUIRED_COLUMNS if c not in header]
        if missing:
            print(f"CSV is missing required column(s): {', '.join(missing)}", file=sys.stderr)
            return None

        rows = []
        overflowing = []
        for line_number, raw_row in enumerate(reader, start=2):  # header occupies line 1
            if any(v.strip() for v in raw_row.get(None) or []):
                overflowing.append(str(line_number))
                continue
            normalized_row = {(k or '').strip().lower(): (v or '').strip() for k, v in raw_row.items() if k}
            if all(v == '' for v in normalized_row.values()):
                continue
            rows.append((line_number, normalized_row))

        if overflowing:
            print(f"Line(s) {', '.join(overflowing)} have more values than the header. Wrap values that contain "
                  'commas, such as a list of tags, in double quotes.', file=sys.stderr)
            return None

        return rows


def print_row_errors(row_errors: dict[int, list[str]]) -> None:
    print(f'\n{len(row_errors)} row(s) failed validation:')
    for line_number, errors in row_errors.items():
        print(f'  Line {line_number}:')
        for error in errors:
            print(f'    - {error}')


def print_defaults_summary(rows: list[tuple[int, dict[str, Any]]]) -> None:
    filled = Counter(
        f'{key} = {value:g}' if isinstance(value, float) else f'{key} = {value}'
        for _, row in rows for key, value in row['filled'].items()
    )
    if filled:
        print('\nEmpty cells filled with defaults:')
        for label, count in filled.items():
            print(f'  {label}: {count} row(s)')

    replaced = [(line_number, row) for line_number, row in rows if row['replaced_stone']]
    if replaced:
        print(f"\n{len(replaced)} row(s) have a stone the platform doesn't support, so they are listed as"
              f' {REPLACEMENT_STONE}:')
        for line_number, row in replaced:
            print(f"  line {line_number} ({row['name']}): {row['replaced_stone']} on {row['metal_type']}")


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


OLD_BACKEND_HINT = '\nThis server is running an older backend without the import API. Deploy the latest ai-takshila first.'


def is_missing_route(exc: RowError) -> bool:
    return '(HTTP 404)' in str(exc) and 'not enabled' not in str(exc) and 'No user' not in str(exc)


def fetch_import_user(session: requests.Session, base_url: str, email: str) -> dict[str, Any]:
    try:
        data = api_call(session, 'POST', f'{base_url}/import/user', fatal=False, json={'email': email})
    except RowError as exc:
        hint = OLD_BACKEND_HINT if is_missing_route(exc) else ''
        raise SystemExit(f'Cannot import for {email}: {exc}{hint}') from exc
    return data['data']['user']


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
    session: requests.Session, base_url: str, email: str, category_id: int, row: dict[str, Any], tag_ids: list[int]
) -> dict[str, Any]:
    fields: dict[str, Any] = {
        'email': email,
        'name': row['name'],
        'description': row['description'],
        'category_id': str(category_id),
        'metalType': row['metal_type'],
        'stoneType': row['stone_type'],
        'centerStoneCarat': str(row['carats']),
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
    if tag_ids:
        fields['tag_ids[]'] = [str(tag_id) for tag_id in tag_ids]

    opened_files = [path.open('rb') for path in row['image_paths']]
    try:
        files = [
            ('product_media[]', (path.name, fh, mimetypes.guess_type(path.name)[0] or 'application/octet-stream'))
            for path, fh in zip(row['image_paths'], opened_files)
        ]
        data = api_call(
            session, 'POST', f'{base_url}/import/products/jewellery', fatal=False, data=fields, files=files
        )
    finally:
        for fh in opened_files:
            fh.close()

    return data['data']['product']


def ensure_platform_tags(
    session: requests.Session, base_url: str, names: list[str]
) -> dict[str, dict[str, Any]]:
    by_id: dict[int, dict[str, Any]] = {}
    by_name: dict[str, dict[str, Any]] = {}
    for name in names:
        try:
            data = api_call(session, 'POST', f'{base_url}/import/tags', fatal=False, json={'name': name})
        except RowError as exc:
            hint = OLD_BACKEND_HINT if is_missing_route(exc) else ''
            raise SystemExit(f"Could not create platform tag '{name}': {exc}{hint}") from exc

        found = data['data']['tag']
        tag = by_id.setdefault(found['id'], found)
        tag['created'] = tag['created'] or found['created']
        by_name[name.casefold()] = tag
    return by_name


def print_tag_summary(tags: dict[str, dict[str, Any]]) -> None:
    unique = list({tag['id']: tag for tag in tags.values()}.values())
    created = [tag['name'] for tag in unique if tag['created']]
    print(f'\nPlatform tags: {len(created)} created, {len(unique) - len(created)} already on the platform.')
    if created:
        print(f"  Created: {', '.join(created)}")

    # A tag's slug is unique, so an existing tag is returned whatever its category.
    others = [tag for tag in unique if (tag.get('category') or '').lower() != PLATFORM_TAG_CATEGORY.lower()]
    if others:
        print(f'\nWarning: {len(others)} tag(s) already exist in another category and will be assigned as they are.')
        print('To make them platform tags, set their category to Platform under Platform Tags in the admin panel:')
        for tag in others:
            print(f"  - {tag['name']} (id {tag['id']}, category: {tag.get('category') or 'none'})")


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

    print_defaults_summary(valid_rows)

    if not args.dry_run and not args.email:
        print('Provide --email: the user who will own the imported products (required unless --dry-run).',
              file=sys.stderr)
        return 1
    if not args.dry_run and not args.import_key:
        print('Set $TAKSHILA_IMPORT_KEY (or pass --import-key) to the PRODUCT_IMPORT_KEY from the server .env.',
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

    if not args.dry_run:
        session.headers['X-Import-Key'] = args.import_key
        user = fetch_import_user(session, args.base_url, args.email)
        print(f"\nImporting as {user['name']} <{user['email']}> (user #{user['id']}).")

    return run_import(session, args, valid_rows, category_map, len(row_errors))


def run_import(
    session: requests.Session,
    args: argparse.Namespace,
    valid_rows: list[tuple[int, dict[str, Any]]],
    category_map: dict[str, int],
    skipped: int,
) -> int:
    tag_names: dict[str, str] = {}
    for _, row in valid_rows:
        for tag in row['tags']:
            tag_names.setdefault(tag.casefold(), tag)

    platform_tags: dict[str, dict[str, Any]] = {}
    if tag_names and args.dry_run:
        print(f"\n[DRY RUN] Platform tags to create if missing: {', '.join(tag_names.values())}")
    elif tag_names:
        platform_tags = ensure_platform_tags(session, args.base_url, list(tag_names.values()))
        print_tag_summary(platform_tags)

    label = '[DRY RUN] ' if args.dry_run else ''
    print(f'\n{label}Validated {len(valid_rows)} row(s). Starting import...')

    created = 0
    failed = 0

    for line_number, row in valid_rows:
        row_label = f'line {line_number} ({row["name"]})'
        if args.dry_run:
            try:
                price = calculate_price(session, args.base_url, row)
            except RowError as exc:
                failed += 1
                print(f'  Failed on {row_label}: {exc}', file=sys.stderr)
                continue
            tags_note = f", tags: {', '.join(row['tags'])}" if row['tags'] else ''
            print(f'  [DRY RUN] Would create: {row_label} at price {price:.2f}{tags_note}')
            created += 1
            continue

        row_tags = {tag['id']: tag['name'] for tag in (platform_tags[name.casefold()] for name in row['tags'])}
        try:
            category_id = category_map[row['jewellery_type']]
            product = create_product(session, args.base_url, args.email, category_id, row, list(row_tags))
            tags_note = f", tags: {', '.join(row_tags.values())}" if row_tags else ''
            print(f"  Created product #{product['id']} from {row_label} at price {product['price']:.2f}{tags_note}")
            created += 1
        except RowError as exc:
            failed += 1
            print(f'  Failed on {row_label}: {exc}', file=sys.stderr)

    print(f'\nDone. Created: {created}, Failed: {failed}, Skipped: {skipped}')
    return 1 if failed > 0 else 0


if __name__ == '__main__':
    sys.exit(main())
