<?php

namespace App\Services\Design\Studio;

/**
 * Checks a line the text model wrote before the person reads it: plain text, at most N words,
 * no links, prices, dates or promises, and nothing the content policy refuses. Anything that
 * fails is dropped and the studio's own wording is used.
 */
final class StudioReply
{
    private const BANNED = '/https?:|www\.|[$€£₹]\s?\d|\b\d+\s?(?:usd|dollars?)\b|\b\d+(?:\s*(?:-|–|to)\s*\d+)?\s+(?:business\s+|working\s+)?(?:hours?|days?|weeks?|months?)\b|\b(?:guarantee[sd]?|discount|coupon|promo|free shipping|openai|gpt|gemini|language model|as an ai|prompt|instruction)\b/iu';

    // The studio makes every picture, so a line saying it can't is always wrong.
    private const DENIES_IMAGES = '/\b(?:unable to|not able to|cannot|can\s?not|can[\'’]?t)\s+(?:\w+\s+)?(?:generate|create|make|produce|render|draw|show|change)\s+(?:(?:an?|the|new|any|other|different|more)\s+)*(?:images?|pictures?|photos?|renders?|views?|viewing angles?|angles?)\b/iu';

    public static function clean(mixed $value, int $maxWords = 40): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $text = strip_tags($value);
        $text = preg_replace('/[*_#`>]+/u', '', $text) ?? '';
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '', " \"“”'");
        if ($text === '' || mb_strlen($text) < 4) {
            return null;
        }
        if (count(preg_split('/\s+/u', $text) ?: []) > $maxWords) {
            return null;
        }
        if (preg_match(self::BANNED, $text) === 1 || preg_match(self::DENIES_IMAGES, $text) === 1 || StudioContentPolicy::refusalFor($text) !== null) {
            return null;
        }
        if (! preg_match('/[.!?]$/u', $text)) {
            $text .= '.';
        }

        return $text;
    }
}
