<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Cleans staff-authored rich text (blog posts, job descriptions) before it is stored or shown.
 *
 * Keeps the formatting the CKEditor / Google Docs content actually uses (text styles, headings, lists,
 * tables, links, images) and removes scripts, event handlers, iframes, forms, unsafe URLs and any CSS
 * that could load resources or overlay the page.
 */
final class SafeHtml
{
    private const GLOBAL_ATTRIBUTES = ['style', 'class', 'dir', 'title', 'lang'];

    private const ELEMENTS = [
        'p' => [], 'br' => [], 'span' => [], 'div' => [], 'hr' => [],
        'section' => ['id'], 'aside' => ['id'], 'details' => ['open'], 'summary' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [], 'ins' => [],
        'sub' => [], 'sup' => [], 'small' => [], 'mark' => [], 'code' => [], 'pre' => [], 'blockquote' => [],
        'h1' => [], 'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'], 'h5' => [], 'h6' => [],
        'ul' => [], 'ol' => ['start', 'reversed', 'type'], 'li' => ['value'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'caption' => [], 'colgroup' => ['span'], 'col' => ['span', 'width'],
        'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
    ];

    /** Inline CSS properties kept from editor output; anything else (position, z-index, background images…) is dropped. */
    private const CSS_PROPERTIES = [
        'color', 'background-color', 'font-family', 'font-size', 'font-style', 'font-variant', 'font-weight',
        'line-height', 'letter-spacing', 'text-align', 'text-decoration', 'text-decoration-line',
        'text-decoration-skip-ink', '-webkit-text-decoration-skip', 'text-indent', 'text-transform',
        'vertical-align', 'white-space', 'overflow-wrap', 'word-break', 'word-wrap', 'list-style-type',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'padding-inline-start',
        'border', 'border-width', 'border-style', 'border-color', 'border-collapse', 'border-spacing',
        'border-top', 'border-right', 'border-bottom', 'border-left',
        'width', 'height', 'max-width', 'min-width', 'aspect-ratio', 'overflow', 'float', 'clear', 'table-layout',
    ];

    /** CKEditor and blog section renderer class names; arbitrary storefront utility classes are dropped. */
    private const CLASS_PATTERN = '/^(blog-[a-z0-9-]+|ck-[a-z0-9-]+|image[a-z0-9_-]*|table[a-z0-9_-]*|text-(left|right|center|justify)|marker[a-z0-9-]*)$/';

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        return self::sanitizer()->sanitize($html);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer !== null) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https'])
            ->allowRelativeMedias()
            ->withMaxInputLength(-1)
            ->withAttributeSanitizer(self::styleAndClassSanitizer());

        foreach (self::ELEMENTS as $element => $attributes) {
            $config = $config->allowElement($element, [...self::GLOBAL_ATTRIBUTES, ...$attributes]);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }

    private static function styleAndClassSanitizer(): AttributeSanitizerInterface
    {
        return new class(self::CSS_PROPERTIES, self::CLASS_PATTERN) implements AttributeSanitizerInterface
        {
            /** @param list<string> $properties */
            public function __construct(private array $properties, private string $classPattern) {}

            public function getSupportedElements(): ?array
            {
                return null;
            }

            public function getSupportedAttributes(): ?array
            {
                return ['style', 'class'];
            }

            public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
            {
                $kept = $attribute === 'class' ? $this->classes($value) : $this->declarations($value);

                return $kept === '' ? null : $kept;
            }

            private function classes(string $value): string
            {
                $tokens = preg_split('/\s+/', strtolower(trim($value))) ?: [];

                return implode(' ', array_filter($tokens, fn (string $token) => preg_match($this->classPattern, $token) === 1));
            }

            private function declarations(string $value): string
            {
                $kept = [];

                foreach (explode(';', $value) as $declaration) {
                    [$property, $propertyValue] = array_pad(explode(':', $declaration, 2), 2, '');
                    $property = strtolower(trim($property));
                    $propertyValue = trim($propertyValue);

                    if ($propertyValue === ''
                        || ! in_array($property, $this->properties, true)
                        || preg_match('/url\s*\(|expression|image-set|javascript:|vbscript:|@import|\\\\|\/\*|[<>{}]/i', $propertyValue) === 1) {
                        continue;
                    }

                    $kept[] = $property.': '.$propertyValue;
                }

                return implode('; ', $kept);
            }
        };
    }
}
