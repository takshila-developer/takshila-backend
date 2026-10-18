<?php

namespace App\Support;

class CmsFormHelper
{
    /**
     * section_key => [dotted paths, relative to the section's data root, that hold
     * product-list arrays]. These get the "paste a product URL" fetch control in the
     * admin form instead of (or alongside) manual name/price/image fields.
     */
    public const PRODUCT_LIST_PATHS = [
        'halloween' => ['products'],
        'engagement' => ['items'],
        'product_showcase' => ['items'],
    ];

    public static function isProductListPath(string $sectionKey, string $dottedPath): bool
    {
        return in_array($dottedPath, self::PRODUCT_LIST_PATHS[$sectionKey] ?? [], true);
    }

    /** Heuristic: does this key hold an image URL (so the admin form should show an uploader)? */
    public static function isImageField(string $key): bool
    {
        $key = strtolower($key);
        foreach (['image', 'logo', 'icon', 'avatar', 'picture', 'thumbnail', 'photo', 'social', 'art'] as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }

    public static function humanizeKey(string $key): string
    {
        return ucfirst(str_replace(['_', '-'], ' ', $key));
    }

    /**
     * True if every key in the array is sequential-int-like (i.e. it should be
     * treated/encoded as a JSON list, not an object).
     */
    public static function isList(array $value): bool
    {
        if ($value === []) {
            return true;
        }

        foreach (array_keys($value) as $key) {
            if (! is_int($key) && ! ctype_digit((string) $key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Form submission of a list with a removed middle row leaves gaps in the numeric
     * keys (e.g. 0, 2, 3) — PHP's json_encode would then emit a JSON object instead of
     * an array, breaking the frontend's .map() calls. Recursively re-index every
     * numeric-keyed sub-array so saved CMS data always round-trips as proper JSON lists.
     */
    public static function reindexLists(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $mapped = [];
        foreach ($value as $key => $item) {
            $mapped[$key] = self::reindexLists($item);
        }

        return self::isList($mapped) ? array_values($mapped) : $mapped;
    }
}
