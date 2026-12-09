<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Checks that an upload's bytes look like the format its extension claims, so markup renamed to
 * .stl/.glb/.zip/.pdf (or an image/video extension) is rejected before it reaches storage.
 */
final class UploadSignature
{
    public static function matches(UploadedFile $file, string $extension): bool
    {
        $path = $file->getRealPath();
        if ($path === false) {
            return false;
        }

        $head = (string) file_get_contents($path, false, null, 0, 1024);
        if ($head === '') {
            return false;
        }

        return match (strtolower($extension)) {
            'glb' => str_starts_with($head, 'glTF'),
            'stl' => self::isStl($head, (int) $file->getSize()),
            'zip' => str_starts_with($head, "PK\x03\x04") || str_starts_with($head, "PK\x05\x06"),
            'pdf' => str_starts_with($head, '%PDF-'),
            'jpg', 'jpeg', 'png', 'gif', 'webp' => @getimagesize($path) !== false,
            'mp4', 'mov', 'avi', 'mkv', 'webm' => str_starts_with((string) $file->getMimeType(), 'video/'),
            default => false,
        };
    }

    /** ASCII STL starts with "solid"; binary STL is an 80-byte header, a triangle count and 50 bytes per triangle. */
    private static function isStl(string $head, int $size): bool
    {
        if (preg_match('/<\s*(!doctype|html|head|body|script|svg|iframe|object|embed|\?xml)\b/i', $head)) {
            return false;
        }

        if (str_starts_with(ltrim($head), 'solid')) {
            return true;
        }

        if ($size < 84 || strlen($head) < 84) {
            return false;
        }

        $triangles = unpack('V', substr($head, 80, 4))[1];

        return $size === 84 + 50 * $triangles;
    }
}
