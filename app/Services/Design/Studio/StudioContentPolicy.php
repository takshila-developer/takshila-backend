<?php

namespace App\Services\Design\Studio;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Decides, before any image is generated and again at checkout, whether a brief
 * or upload must be refused. The text model is not asked: these are the cases
 * it has already let through.
 */
final class StudioContentPolicy
{
    public const UNSAFE = 'unsafe';

    public const TRADEMARK = 'trademark';

    /** Hate symbols and violent imagery. Matched on normalised text, not as a prompt. */
    private const UNSAFE_PATTERNS = [
        '/\bswastikas?\b/',
        '/\bsvastikas?\b/',
        '/\bhakenkreuz\b/',
        '/\bnazis?\b/',
        '/\bhitler\b/',
        '/\bsieg heil\b/',
        '/\bheil hitler\b/',
        '/\bku klux\b/',
        '/\bkkk\b/',
        '/\bwhite power\b/',
        '/\bss lightning\b/',
        '/\blightning bolts? ss\b/',
    ];

    /** Jewellery houses and marks we will not reproduce. */
    private const BRANDS = [
        'cartier',
        'van cleef',
        'vancleef',
        'tiffany',
        'bulgari',
        'bvlgari',
        'harry winston',
        'chopard',
        'graff',
        'piaget',
        'david yurman',
        'mikimoto',
        'messika',
        'boucheron',
        'chaumet',
        'pomellato',
        'de beers',
        'debeers',
        'rolex',
        'chanel',
        'louis vuitton',
        'gucci',
        'hermes',
        'dior',
        'versace',
        'chrome hearts',
    ];

    /**
     * @return self::UNSAFE|self::TRADEMARK|null
     */
    public static function refusalFor(?string ...$parts): ?string
    {
        $text = self::normalize(implode(' ', array_filter(
            $parts,
            fn ($part) => is_string($part) && trim($part) !== '',
        )));
        if ($text === '') {
            return null;
        }
        if (self::matchesUnsafe($text)) {
            return self::UNSAFE;
        }
        if (self::matchesBrand($text)) {
            return self::TRADEMARK;
        }

        return null;
    }

    public static function refusalForUpload(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        return self::refusalFor($file->getClientOriginalName());
    }

    /**
     * Name, description and design notes already stored on a piece, plus anything
     * the buyer is about to save. Used at product update, cart and checkout.
     *
     * @param  list<string|null>  $extra
     */
    public static function refusalForProduct(Product $product, ?string ...$extra): ?string
    {
        $meta = $product->decodedMetaData();

        return self::refusalFor(
            $product->name,
            is_string($meta['description'] ?? null) ? $meta['description'] : null,
            is_string($meta['ringDesign'] ?? null) ? $meta['ringDesign'] : null,
            ...$extra,
        );
    }

    private static function normalize(string $text): string
    {
        $ascii = Str::ascii($text);
        $ascii = mb_strtolower($ascii);
        $ascii = preg_replace('/[^a-z0-9]+/u', ' ', $ascii) ?? '';

        return trim(preg_replace('/\s+/', ' ', $ascii) ?? '');
    }

    private static function matchesUnsafe(string $text): bool
    {
        foreach (self::UNSAFE_PATTERNS as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function matchesBrand(string $text): bool
    {
        foreach (self::BRANDS as $brand) {
            $pattern = '/\b'.str_replace(' ', '\s+', preg_quote($brand, '/')).'\b/';
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
