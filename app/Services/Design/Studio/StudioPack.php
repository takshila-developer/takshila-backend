<?php

namespace App\Services\Design\Studio;

use Illuminate\Support\Str;

/**
 * The jewellery category pack: the Spec schema, the words that set each field, the rules
 * that decide when the assistant asks questions, and everything derived from a Spec
 * (tags, directions, names, generation payload).
 *
 * Pure and stateless on purpose: the same rules drive the model prompt, the validation of
 * whatever the model returns, and the deterministic fallback when no model is reachable.
 */
final class StudioPack
{
    public const ID = 'jewelry';

    public const BRIEF_MAX_LENGTH = 600;

    public const TITLE_MAX_LENGTH = self::NAME_MAX_LENGTH;

    public const NAME_MAX_LENGTH = 40;

    public const MAX_QUESTIONS = 3;

    public const SURPRISE = 'Surprise me';

    public const OTHER = 'Other…';

    /** Spec fields, in the order the first matching word wins. */
    public const FIELDS = ['category', 'shape', 'stone', 'gem', 'metal', 'style', 'occasion', 'details'];

    public const CATEGORIES = ['Ring', 'Earrings', 'Necklace', 'Pendant', 'Bracelet', 'Cufflinks', 'Anklet', 'Brooch', 'Charm'];

    public const SHAPES = ['Oval', 'Round', 'Pear', 'Marquise', 'Princess', 'Cushion', 'Heart', 'Radiant', 'Emerald cut'];

    public const STONES = ['Diamond', 'Moissanite', 'Sapphire', 'No stone'];

    public const METALS = [
        'Yellow gold', 'White gold', 'Rose gold',
        'Yellow gold plated', 'White gold plated', 'Rose gold plated', 'Gold plated',
        'Platinum', 'Silver',
    ];

    public const STYLES = ['Vintage', 'Modern minimal', 'Nature-inspired', 'Bold statement', 'Classic'];

    public const OCCASIONS = ['Engagement', 'Anniversary', 'Birthday', 'Wedding', 'Gift for her', 'Gift for him', 'Just for me'];

    public const DETAILS = [
        'Hidden halo', 'Halo', 'Pavé band', 'Twisted band', 'Split shank',
        'Three stone', 'Cluster', 'Initial', 'Engraving', 'Side stones',
    ];

    public const DIRECTIONS = [
        [
            'key' => 'timeless',
            'letter' => 'A',
            'title' => 'Timeless',
            'lead' => 'Classic proportions and quiet luxury',
            'prompt' => 'Direction "Timeless": classic proportions, quiet luxury and heirloom lines.',
        ],
        [
            'key' => 'modern',
            'letter' => 'B',
            'title' => 'Modern',
            'lead' => 'Clean geometry and a lighter feel',
            'prompt' => 'Direction "Modern": clean geometry, lighter visual weight and a contemporary setting.',
        ],
        [
            'key' => 'signature',
            'letter' => 'C',
            'title' => 'Signature',
            'lead' => 'A distinctive silhouette with a personal detail',
            'prompt' => 'Direction "Signature": a distinctive silhouette with one memorable, personal detail.',
        ],
    ];

    /** Tap-to-answer tweaks under the directions. */
    public const TWEAKS = [
        'simpler' => 'Simpler',
        'bolder' => 'Bolder',
        'more_vintage' => 'More vintage',
        'more_classic' => 'More classic',
    ];

    private const STARTERS = [
        ['label' => 'Oval halo ring', 'brief' => 'An oval diamond ring in yellow gold with a hidden halo'],
        ['label' => 'A gift for my sister', 'brief' => "Something delicate for my sister's birthday"],
        ['label' => 'Rose gold leaf hoops', 'brief' => 'Leaf-shaped hoops in rose gold'],
        ['label' => 'Signet ring for him', 'brief' => 'A bold signet ring for him'],
    ];

    /** Question per Spec field, in the order they are asked. */
    private const QUESTION_PROMPTS = [
        'category' => 'What are we making?',
        'style' => 'What feeling should it have?',
        'stone' => 'Which stone do you have in mind?',
        'occasion' => 'Who is it for?',
    ];

    private const QUESTION_FIELD_VALUES = [
        'category' => self::CATEGORIES,
        'style' => self::STYLES,
        'stone' => self::STONES,
        'occasion' => self::OCCASIONS,
    ];

    /** Alternative wordings a model (or a person) may use, mapped to the pack's own values. */
    private const ALIASES = [
        'category' => [
            'rings' => 'Ring', 'earring' => 'Earrings', 'necklaces' => 'Necklace', 'pendants' => 'Pendant',
            'bracelets' => 'Bracelet', 'bangle' => 'Bracelet', 'bangles' => 'Bracelet', 'cufflink' => 'Cufflinks',
            'anklets' => 'Anklet', 'ankle chain' => 'Anklet', 'brooches' => 'Brooch', 'pin' => 'Brooch', 'charms' => 'Charm',
        ],
        'shape' => [
            'emerald' => 'Emerald cut', 'emerald cut' => 'Emerald cut', 'pear shaped' => 'Pear', 'heart shaped' => 'Heart',
        ],
        'stone' => [
            'diamonds' => 'Diamond', 'lab diamond' => 'Diamond', 'lab grown diamond' => 'Diamond', 'lab grown' => 'Diamond',
            'moissanites' => 'Moissanite', 'sapphires' => 'Sapphire',
            'none' => 'No stone', 'no stones' => 'No stone', 'metal only' => 'No stone', 'plain' => 'No stone',
        ],
        'metal' => [
            'gold' => 'Yellow gold', 'pink gold' => 'Rose gold', 'sterling silver' => 'Silver', 'platinum 950' => 'Platinum',
            'vermeil' => 'Gold plated', 'gold vermeil' => 'Gold plated', 'pink gold plated' => 'Rose gold plated',
        ],
        'style' => [
            'modern' => 'Modern minimal', 'minimal' => 'Modern minimal', 'minimalist' => 'Modern minimal',
            'nature' => 'Nature-inspired', 'nature inspired' => 'Nature-inspired', 'bold' => 'Bold statement',
            'statement' => 'Bold statement', 'antique' => 'Vintage', 'art deco' => 'Vintage', 'timeless' => 'Classic',
        ],
        'occasion' => [
            'proposal' => 'Engagement', 'propose' => 'Engagement', 'anniversary gift' => 'Anniversary',
            'for her' => 'Gift for her', 'for him' => 'Gift for him', 'for me' => 'Just for me', 'myself' => 'Just for me',
        ],
        'details' => [
            'pave' => 'Pavé band', 'pave band' => 'Pavé band', 'twist' => 'Twisted band', 'trilogy' => 'Three stone',
            'three stones' => 'Three stone', 'initials' => 'Initial', 'engraved' => 'Engraving', 'accent stones' => 'Side stones',
            'accents' => 'Side stones',
        ],
    ];

    /** Keyword fallback, used only when no model is reachable. Ordered pairs: first match wins. */
    private const KEYWORDS = [
        'category' => [
            ['Ring', ['ring', 'band', 'solitaire', 'engagement']],
            ['Earrings', ['earring', 'stud', 'hoop', 'huggies', 'huggie']],
            ['Necklace', ['necklace', 'chain', 'choker']],
            ['Pendant', ['pendant', 'locket']],
            ['Bracelet', ['bracelet', 'bangle', 'cuff', 'tennis']],
            ['Cufflinks', ['cufflink']],
            ['Anklet', ['anklet', 'ankle chain']],
            ['Brooch', ['brooch', 'pin']],
            ['Charm', ['charm']],
        ],
        'shape' => [
            ['Emerald cut', ['emerald cut']],
            ['Oval', ['oval']], ['Round', ['round']], ['Pear', ['pear']], ['Marquise', ['marquise']],
            ['Princess', ['princess']], ['Cushion', ['cushion']], ['Heart', ['heart']], ['Radiant', ['radiant']],
        ],
        'stone' => [
            ['Diamond', ['diamond', 'lab grown', 'lab-grown']],
            ['Moissanite', ['moissanite']],
            ['Sapphire', ['sapphire', 'ruby', 'emerald']],
            ['No stone', ['metal only', 'no stone', 'plain']],
        ],
        'metal' => [
            ['White gold plated', ['white gold plated']],
            ['Rose gold plated', ['rose gold plated', 'pink gold plated']],
            ['Yellow gold plated', ['yellow gold plated']],
            ['Gold plated', ['gold plated', 'vermeil']],
            ['White gold', ['white gold']],
            ['Rose gold', ['rose gold', 'pink gold']],
            ['Yellow gold', ['yellow gold']],
            ['Platinum', ['platinum']],
            ['Silver', ['silver']],
            ['Yellow gold', ['gold']],
        ],
        'style' => [
            ['Vintage', ['antique', 'art deco', 'heirloom', 'vintage']],
            ['Modern minimal', ['minimal', 'dainty', 'delicate', 'modern']],
            ['Nature-inspired', ['leaf', 'floral', 'vine', 'butterfly', 'flower', 'nature']],
            ['Bold statement', ['bold', 'chunky', 'statement']],
            ['Classic', ['classic', 'timeless']],
        ],
        'occasion' => [
            ['Engagement', ['propose', 'proposal']],
            ['Anniversary', ['anniversary']],
            ['Birthday', ['birthday']],
            ['Wedding', ['wedding']],
            ['Gift for her', ['mother', 'mom', 'wife', 'sister', 'girlfriend', 'daughter', 'for her']],
            ['Gift for him', ['husband', 'dad', 'father', 'boyfriend', 'brother', 'for him']],
            ['Just for me', ['myself', 'for me']],
        ],
        'details' => [
            ['Hidden halo', ['hidden halo']],
            ['Halo', ['halo']],
            ['Pavé band', ['pave']],
            ['Twisted band', ['twist']],
            ['Split shank', ['split shank']],
            ['Three stone', ['trilogy', 'three stone']],
            ['Cluster', ['cluster']],
            ['Initial', ['initial', 'letter']],
            ['Engraving', ['engrave']],
            ['Side stones', ['accent', 'side stone']],
        ],
    ];

    /** Colour words the fallback reads as a gem colour; ruby and emerald map to coloured sapphire. */
    private const GEM_COLOURS = [
        'pink', 'blue', 'red', 'green', 'yellow', 'orange', 'purple', 'teal', 'mint', 'white', 'black',
        'champagne', 'peach', 'lavender', 'violet', 'navy',
    ];

    private const STONES_WITH_GEM = ['Diamond', 'Moissanite', 'Sapphire'];

    /** Ruby and emerald are coloured sapphire in the studio's stone families. */
    private const GEM_STONES = [
        'ruby' => 'Red',
        'emerald' => 'Green',
    ];

    /** The gem atelier's colour ids, as words the image model understands. */
    private const ATELIER_COLOURS = [
        'colorless' => 'colorless',
        'near-colorless' => 'near-colorless',
        'faint-yellow' => 'faint yellow',
        'champagne' => 'champagne',
        'black' => 'black',
        'royal-blue' => 'royal blue',
        'cornflower-blue' => 'cornflower blue',
        'montana' => 'Montana teal-blue',
        'ruby-red' => 'ruby red',
        'pink-rose' => 'rose pink',
        'canary-yellow' => 'canary yellow',
        'amber-orange' => 'amber orange',
        'bottle-green' => 'bottle green',
        'lime-green' => 'lime green',
        'peacock-teal' => 'peacock teal',
        'regal-purple' => 'regal purple',
        'alexandrite' => 'alexandrite purple-grey',
        'white' => 'white',
    ];

    private const DETAIL_PHRASES = [
        'Hidden halo' => 'a hidden halo',
        'Halo' => 'a halo',
        'Pavé band' => 'a pavé band',
        'Twisted band' => 'a twisted band',
        'Split shank' => 'a split shank',
        'Three stone' => 'a three-stone setting',
        'Cluster' => 'a cluster setting',
        'Initial' => 'an initial',
        'Engraving' => 'engraving',
        'Side stones' => 'side stones',
    ];

    private const STYLE_WORDS = [
        'Vintage' => 'vintage',
        'Modern minimal' => 'minimal',
        'Nature-inspired' => 'nature-inspired',
        'Bold statement' => 'bold',
        'Classic' => 'classic',
    ];

    private const NAME_POOLS = [
        'style' => [
            'Vintage' => ['Margot', 'Belle', 'The Deco', 'Odette'],
            'Modern minimal' => ['Lumière', 'Solstice', 'Everly', 'Linea'],
            'Nature-inspired' => ['Fern', 'Willow', 'Petal', 'Ivy'],
            'Bold statement' => ['Regalia', 'Empress', 'Ember', 'Monarch'],
            'Classic' => ['The Heirloom', 'Eleanor', 'Aurelia', 'Grace'],
        ],
        'stone' => [
            'Sapphire' => ['Midnight', 'Blue Hour', 'Azure'],
            'Diamond' => ['Starlight', 'Aurora', 'Lumen'],
            'Moissanite' => ['Prism', 'Moonbeam', 'Aurelle'],
        ],
        'default' => ['Lumière', 'Solstice', 'Everly'],
    ];

    private const REFUSALS = [
        'off_topic' => "I can only help design jewelry here. Describe a piece you'd like made, for example a ring, earrings or a pendant.",
        'unsafe' => "I can't design that. It asks for a hate symbol or violent imagery, which we don't make. Describe a piece of jewelry you'd like and I'll take it from there.",
        'trademark' => "I can't copy a branded design or its logo. Describe an original piece and I'll design that instead.",
        'not_offered' => "We don't offer pearls, sorry. A lab-grown diamond, moissanite or sapphire would look lovely instead. Tell me which you'd like and I'll design it.",
    ];

    /** @var array<string, array<string, string>>|null */
    private static ?array $lookup = null;

    // ------------------------------------------------------------------ schema

    /**
     * @return array<string, list<string>>
     */
    public static function vocabulary(): array
    {
        return [
            'category' => self::CATEGORIES,
            'shape' => self::SHAPES,
            'stone' => self::STONES,
            'metal' => self::METALS,
            'style' => self::STYLES,
            'occasion' => self::OCCASIONS,
            'details' => self::DETAILS,
        ];
    }

    /**
     * @return list<array{label: string, brief: string}>
     */
    public static function starters(): array
    {
        return self::STARTERS;
    }

    /**
     * The client-facing pack description (chips and limits), so a different craft pack can
     * swap these without touching the chat.
     *
     * @return array<string, mixed>
     */
    public static function describe(): array
    {
        $tweaks = [];
        foreach (self::TWEAKS as $key => $label) {
            $tweaks[] = ['key' => $key, 'label' => $label];
        }

        return [
            'id' => self::ID,
            'brief_max_length' => self::BRIEF_MAX_LENGTH,
            'name_max_length' => self::NAME_MAX_LENGTH,
            'categories' => self::CATEGORIES,
            'starters' => self::STARTERS,
            'tweaks' => $tweaks,
        ];
    }

    public static function refusalText(string $code): string
    {
        return self::REFUSALS[$code] ?? self::REFUSALS['off_topic'];
    }

    public static function isRefusalCode(?string $code): bool
    {
        return is_string($code) && isset(self::REFUSALS[$code]);
    }

    /** 'not_offered' when the words ask for a material Takshila does not sell (pearls). */
    public static function notOffered(?string ...$parts): ?string
    {
        $text = implode(' ', array_filter($parts, fn ($part) => is_string($part) && trim($part) !== ''));

        return preg_match('/\bpearls?\b/iu', $text) ? 'not_offered' : null;
    }

    // -------------------------------------------------------------- normalising

    /**
     * Reduces any wording to a comparable key: no accents, lower case, single spaces,
     * hyphens and underscores read as spaces.
     */
    private static function key(string $value): string
    {
        $ascii = Str::ascii($value);
        $ascii = preg_replace('/[\-_]+/', ' ', mb_strtolower($ascii)) ?? '';
        $ascii = preg_replace('/[^a-z0-9 ]+/', '', $ascii) ?? '';

        return trim(preg_replace('/\s+/', ' ', $ascii) ?? '');
    }

    /**
     * @return array<string, string> comparable key => pack value, for one field
     */
    private static function lookupFor(string $field): array
    {
        if (self::$lookup === null) {
            self::$lookup = [];
            foreach (self::vocabulary() as $name => $values) {
                $map = [];
                foreach ($values as $value) {
                    $map[self::key($value)] = $value;
                }
                foreach (self::ALIASES[$name] ?? [] as $alias => $value) {
                    $map[self::key($alias)] = $value;
                }
                self::$lookup[$name] = $map;
            }
        }

        return self::$lookup[$field] ?? [];
    }

    /**
     * The pack's own value for whatever wording was given, or null when it is not in the schema.
     */
    public static function canonical(string $field, mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return self::lookupFor($field)[self::key($value)] ?? null;
    }

    private static function cleanGem(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $gem = trim(preg_replace('/\s+/', ' ', $value) ?? '');
        if ($gem === '' || mb_strlen($gem) > 24 || ! preg_match('/^[\p{L}][\p{L} \-]*$/u', $gem)) {
            return null;
        }
        if (in_array(mb_strtolower($gem), ['a', 'an', 'the', 'no', 'null', 'none', 'unknown'], true)) {
            return null;
        }

        return mb_convert_case($gem, MB_CASE_TITLE, 'UTF-8');
    }

    // --------------------------------------------------------------------- spec

    /**
     * Keeps only schema fields with schema values; anything else a model sent is dropped.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function sanitizeSpec(array $raw): array
    {
        $spec = [];
        foreach (['category', 'shape', 'stone', 'metal', 'style', 'occasion'] as $field) {
            $value = self::canonical($field, $raw[$field] ?? null);
            if ($value !== null) {
                $spec[$field] = $value;
            }
        }

        $gem = self::cleanGem($raw['gem'] ?? null);
        if (! isset($spec['stone']) && is_string($raw['stone'] ?? null)) {
            $gemStone = self::GEM_STONES[self::key($raw['stone'])] ?? null;
            if ($gemStone !== null) {
                $spec['stone'] = 'Sapphire';
                $gem ??= $gemStone;
            }
        }
        if ($gem !== null) {
            $spec['gem'] = $gem;
        }

        $details = [];
        foreach ((array) ($raw['details'] ?? []) as $item) {
            $value = self::canonical('details', $item);
            if ($value !== null && ! in_array($value, $details, true)) {
                $details[] = $value;
            }
        }
        if ($details !== []) {
            $spec['details'] = $details;
        }

        return self::normalizeSpec($spec);
    }

    /**
     * Enforces the relations between fields and returns the Spec in canonical key order.
     *
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    public static function normalizeSpec(array $spec): array
    {
        $stone = $spec['stone'] ?? null;
        if ($stone === 'No stone') {
            unset($spec['shape'], $spec['gem']);
        }
        if (isset($spec['gem']) && ($stone === null || ! in_array($stone, self::STONES_WITH_GEM, true))) {
            unset($spec['gem']);
        }

        $details = array_values(array_unique((array) ($spec['details'] ?? [])));
        if (in_array('Hidden halo', $details, true) && in_array('Halo', $details, true)) {
            $details = array_values(array_diff($details, ['Halo']));
        }
        if ($details === []) {
            unset($spec['details']);
        } else {
            $spec['details'] = array_slice($details, 0, count(self::DETAILS));
        }

        $ordered = [];
        foreach (self::FIELDS as $field) {
            if (isset($spec[$field]) && $spec[$field] !== '' && $spec[$field] !== []) {
                $ordered[$field] = $spec[$field];
            }
        }

        return $ordered;
    }

    /**
     * Folds one reading of a message into the Spec. Only what the message mentions changes,
     * so the brief builds up across the conversation.
     *
     * @param  array<string, mixed>  $spec
     * @param  array{spec?: array<string, mixed>, details_add?: list<string>, details_remove?: list<string>}  $patch
     * @return array<string, mixed>
     */
    public static function applyPatch(array $spec, array $patch): array
    {
        $next = $spec;
        $changes = self::sanitizeSpec((array) ($patch['spec'] ?? []));

        foreach (['category', 'shape', 'stone', 'metal', 'style', 'occasion', 'gem'] as $field) {
            if (isset($changes[$field])) {
                $next[$field] = $changes[$field];
            }
        }

        // A gem colour belongs to one stone family, so a new stone without its own colour resets it.
        if (isset($changes['stone']) && $changes['stone'] !== ($spec['stone'] ?? null) && ! isset($changes['gem'])) {
            unset($next['gem']);
        }

        $details = (array) ($spec['details'] ?? []);
        $remove = self::sanitizeSpec(['details' => (array) ($patch['details_remove'] ?? [])])['details'] ?? [];
        $add = self::sanitizeSpec(['details' => (array) ($patch['details_add'] ?? [])])['details'] ?? [];

        $details = array_values(array_diff($details, $remove));
        foreach ($add as $detail) {
            if ($detail === 'Hidden halo') {
                $details = array_values(array_diff($details, ['Halo']));
            } elseif ($detail === 'Halo') {
                $details = array_values(array_diff($details, ['Hidden halo']));
            }
            if (! in_array($detail, $details, true)) {
                $details[] = $detail;
            }
        }
        $next['details'] = $details;

        return self::normalizeSpec($next);
    }

    /**
     * Surprise me and Skip leave a field open; the studio then fills these before generating.
     *
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    public static function withDefaults(array $spec): array
    {
        $spec['category'] = $spec['category'] ?? 'Ring';
        $spec['style'] = $spec['style'] ?? 'Classic';

        return self::normalizeSpec($spec);
    }

    // ------------------------------------------------------------ tags / asking

    /**
     * The tags shown on the Understand card, for example "Ring · Oval diamond · Yellow gold".
     *
     * @param  array<string, mixed>  $spec
     * @return list<string>
     */
    public static function tags(array $spec): array
    {
        $tags = [];
        if (! empty($spec['category'])) {
            $tags[] = $spec['category'];
        }

        $stone = $spec['stone'] ?? null;
        $shape = $spec['shape'] ?? null;
        $gem = $spec['gem'] ?? null;
        $stoneWords = $stone === null ? null : ($gem ? $gem.' '.mb_strtolower($stone) : $stone);

        if ($shape && $stoneWords) {
            $tags[] = $shape.' '.mb_strtolower($stoneWords);
        } elseif ($shape) {
            $tags[] = $shape;
        } elseif ($stoneWords) {
            $tags[] = $stoneWords;
        }

        foreach (['metal', 'style', 'occasion'] as $field) {
            if (! empty($spec[$field])) {
                $tags[] = $spec[$field];
            }
        }
        foreach ((array) ($spec['details'] ?? []) as $detail) {
            $tags[] = $detail;
        }

        return array_values($tags);
    }

    /**
     * A brief is vague when it has no category, or fewer than two of: a style, a stone or
     * shape, a metal, any detail.
     *
     * @param  array<string, mixed>  $spec
     */
    public static function isVague(array $spec): bool
    {
        if (empty($spec['category'])) {
            return true;
        }

        $signals = 0;
        $signals += empty($spec['style']) ? 0 : 1;
        $signals += (empty($spec['stone']) && empty($spec['shape'])) ? 0 : 1;
        $signals += empty($spec['metal']) ? 0 : 1;
        $signals += empty($spec['details']) ? 0 : 1;

        return $signals < 2;
    }

    /**
     * Only the gaps are asked about, in priority order, three at most.
     *
     * @param  array<string, mixed>  $spec
     * @return list<array{key: string, prompt: string, options: list<string>}>
     */
    public static function questions(array $spec): array
    {
        $keys = [];
        if (empty($spec['category'])) {
            $keys[] = 'category';
        }
        if (empty($spec['style'])) {
            $keys[] = 'style';
        }
        if (empty($spec['stone']) && empty($spec['shape'])) {
            $keys[] = 'stone';
        }
        if (count($keys) < self::MAX_QUESTIONS && empty($spec['occasion'])) {
            $keys[] = 'occasion';
        }

        $questions = [];
        foreach (array_slice($keys, 0, self::MAX_QUESTIONS) as $key) {
            $questions[] = [
                'key' => $key,
                'prompt' => self::QUESTION_PROMPTS[$key],
                'options' => [...self::QUESTION_FIELD_VALUES[$key], self::SURPRISE, self::OTHER],
            ];
        }

        return $questions;
    }

    /**
     * Splits tapped answers into choices (applied directly, no model needed) and free text
     * typed under "Other…" (which still needs reading).
     *
     * @param  array<string, mixed>  $answers  field => chosen value, or ['other' => text]
     * @return array{choices: array<string, string>, other: array<string, string>, echo: list<string>}
     */
    public static function readAnswers(array $answers): array
    {
        $choices = [];
        $other = [];
        $echo = [];

        foreach (array_keys(self::QUESTION_PROMPTS) as $field) {
            if (! array_key_exists($field, $answers)) {
                continue;
            }
            $answer = $answers[$field];

            if (is_array($answer)) {
                $text = trim((string) ($answer['other'] ?? ''));
                $text = mb_substr(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '', 0, 60);
                if ($text !== '') {
                    $other[$field] = $text;
                    $echo[] = $text;
                }

                continue;
            }

            if (! is_string($answer) || $answer === self::SURPRISE || $answer === self::OTHER) {
                continue;
            }
            $value = self::canonical($field, $answer);
            if ($value !== null) {
                $choices[$field] = $value;
                $echo[] = $value;
            }
        }

        return ['choices' => $choices, 'other' => $other, 'echo' => $echo];
    }

    // ----------------------------------------------------------- tweaks / copy

    /**
     * Reads a tap on a direction tweak into the Spec.
     *
     * @param  array<string, mixed>  $spec
     * @return array{spec: array<string, mixed>, hint: string, label: string}|null
     */
    public static function applyTweak(array $spec, string $tweak): ?array
    {
        $label = self::TWEAKS[$tweak] ?? null;
        if ($label === null) {
            return null;
        }

        $patch = match ($tweak) {
            'simpler' => ['spec' => ['style' => 'Modern minimal'], 'details_remove' => ['Halo', 'Cluster', 'Pavé band', 'Twisted band', 'Side stones']],
            'bolder' => ['spec' => ['style' => 'Bold statement']],
            'more_vintage' => ['spec' => ['style' => 'Vintage']],
            default => ['spec' => ['style' => 'Classic']],
        };
        $hint = match ($tweak) {
            'simpler' => 'Make these directions simpler, with fewer embellishments and cleaner lines.',
            'bolder' => 'Make these directions bolder, with more presence and dramatic proportions.',
            'more_vintage' => 'Make these directions feel more vintage, with antique-inspired detailing.',
            default => 'Make these directions more classic, with timeless proportions.',
        };

        return ['spec' => self::applyPatch($spec, $patch), 'hint' => $hint, 'label' => $label];
    }

    /**
     * Concrete design choices per piece and direction, used when the text model can't plan them.
     * Each pair is [what the image is told to draw, what the customer reads]; {stone} and {metal}
     * are filled from the Spec. Several options per direction so new rounds look different.
     */
    private const DIRECTION_PLANS = [
        'Ring' => [
            'timeless' => [
                ['a four-prong cathedral setting that lifts the center stone above a slim, tapered band', 'A cathedral setting lifts the {stone} above a slim, tapered {metal} band.'],
                ['a classic six-prong solitaire head on a crisp knife-edge band', 'Six slender prongs hold the {stone} on a crisp knife-edge {metal} band.'],
                ['a low basket setting with a polished, softly rounded band', 'A low basket setting and a softly rounded {metal} band keep the {stone} the focus.'],
            ],
            'modern' => [
                ['a low-profile bezel setting on a flat, comfort-fit band with squared edges', 'A sleek bezel holds the {stone} low on a flat, comfort-fit {metal} band.'],
                ['a tension-style setting where the stone floats between two open ends of the band', 'The {stone} floats between the two open ends of a sculpted {metal} band.'],
                ['an east-west set stone in a thin bezel on a slim, square-profile band', 'Turned east-west in a thin bezel, the {stone} sits on a slim square-edged {metal} band.'],
            ],
            'signature' => [
                ['a split shank that opens around the center stone, with a fine milgrain edge', 'A split shank opens around the {stone}, finished with a fine milgrain edge.'],
                ['a twisted band that rises into a sculpted crown around the stone', 'A twisted {metal} band rises into a sculpted crown around the {stone}.'],
                ['an asymmetric band with one small accent stone set into a single shoulder', 'An asymmetric {metal} band carries one small accent stone beside the {stone}.'],
            ],
        ],
        'Earrings' => [
            'timeless' => [
                ['classic studs in a four-prong basket setting', 'Classic {stone} studs, each held in a four-prong basket of {metal}.'],
                ['small polished hoops with the stone set at the base', 'Polished {metal} hoops with a {stone} set where each hoop meets the lobe.'],
            ],
            'modern' => [
                ['sleek huggie hoops with the stone set flush in the band', 'Sleek {metal} huggies with the {stone} set flush into the band.'],
                ['geometric bezel studs with clean, flat edges', 'Clean geometric bezels frame each {stone} in {metal}.'],
            ],
            'signature' => [
                ['drop earrings with the stone hanging below a sculpted motif', 'The {stone} hangs below a sculpted {metal} motif that moves as you do.'],
                ['climbers that follow the curve of the ear, ending in the stone', 'Climbers follow the curve of the ear in {metal} and end in the {stone}.'],
            ],
        ],
        'Necklace' => [
            'timeless' => [
                ['a solitaire pendant on a fine cable chain', 'A {stone} solitaire on a fine {metal} cable chain.'],
            ],
            'modern' => [
                ['a bezel-set stone on a sleek bar on a fine chain', 'A bezel-set {stone} on a sleek {metal} bar.'],
            ],
            'signature' => [
                ['an organic, sculpted pendant with the stone set off-center', 'An organic {metal} pendant with the {stone} set off-center.'],
            ],
        ],
        'Bracelet' => [
            'timeless' => [
                ['a line of evenly set stones in classic prongs, tennis style', 'A tennis line of evenly set {stone}s in classic {metal} prongs.'],
            ],
            'modern' => [
                ['an open cuff with a single stone set flush at one end', 'An open {metal} cuff with a single {stone} set flush at one end.'],
            ],
            'signature' => [
                ['a chain bracelet with one sculpted station holding the stone', 'A fine {metal} chain with one sculpted station holding the {stone}.'],
            ],
        ],
        'default' => [
            'timeless' => [['classic, balanced proportions with polished surfaces', 'Classic, balanced proportions in polished {metal}, with the {stone} at the center.']],
            'modern' => [['clean geometric lines and a lighter, open profile', 'Clean geometric lines and a lighter, open profile in {metal}, with the {stone} set flush.']],
            'signature' => [['a sculpted, one-of-a-kind silhouette with a personal detail', 'A sculpted, one-of-a-kind {metal} silhouette that frames the {stone}.']],
        ],
        // No stones: the design is all in the metal.
        'metal' => [
            'timeless' => [
                ['polished, gently domed surfaces with softly rounded edges', 'Polished, gently domed {metal} {piece} with softly rounded edges.'],
                ['a high-polish finish with a fine milgrain border', 'High-polish {metal} {piece} edged with a fine milgrain border.'],
            ],
            'modern' => [
                ['clean flat surfaces with crisp squared edges and a brushed finish', 'Clean, flat {metal} {piece} with crisp squared edges and a brushed finish.'],
                ['a slim, open geometric profile', 'Slim, open geometric {metal} {piece} with a light, airy profile.'],
            ],
            'signature' => [
                ['an organic, hand-sculpted form with one sweeping twist', 'Organic, hand-sculpted {metal} {piece} with one sweeping twist.'],
                ['a hammered texture that catches the light', 'Hand-hammered {metal} {piece} with a texture that catches the light.'],
            ],
        ],
    ];

    /**
     * Three distinct design plans (one per direction), from the Spec alone. The same plan steers the
     * image and is the description under it.
     *
     * @param  array<string, mixed>  $spec
     * @return list<array{design: string, description: string}>
     */
    public static function directionPlan(array $spec, int $round = 1, string $seed = ''): array
    {
        $category = (string) ($spec['category'] ?? 'Ring');
        $group = match ($category) {
            'Ring' => 'Ring',
            'Earrings' => 'Earrings',
            'Necklace', 'Pendant', 'Charm' => 'Necklace',
            'Bracelet', 'Anklet' => 'Bracelet',
            default => 'default',
        };
        $stoneName = $spec['stone'] ?? null;
        $metal = mb_strtolower((string) ($spec['metal'] ?? 'gold'));
        $stone = $stoneName === 'No stone' ? null : trim(implode(' ', array_filter([
            isset($spec['shape']) ? mb_strtolower((string) $spec['shape']) : null,
            isset($spec['gem']) ? mb_strtolower((string) $spec['gem']) : null,
            mb_strtolower((string) ($stoneName ?? 'diamond')),
        ])));
        if ($stone === null) {
            $group = 'metal';
        }
        $details = array_map(
            fn (string $d) => self::DETAIL_PHRASES[$d] ?? mb_strtolower($d),
            (array) ($spec['details'] ?? []),
        );
        $offset = abs(crc32($seed)) + max(0, $round - 1);

        $plan = [];
        foreach (self::DIRECTIONS as $i => $direction) {
            $options = self::DIRECTION_PLANS[$group][$direction['key']];
            [$design, $description] = $options[($offset + $i) % count($options)];
            $description = str_replace(
                ['{stone}', '{metal}', '{piece}'],
                [(string) $stone, $metal, mb_strtolower($category)],
                $description,
            );
            if ($details !== []) {
                $description = rtrim($description, '.').', with '.implode(' and ', $details).'.';
                $design .= ', with '.implode(' and ', $details);
            }
            $plan[] = ['design' => $design, 'description' => self::sentenceCase($description)];
        }

        return $plan;
    }

    private static function sentenceCase(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    /**
     * A one-line description of a direction, built from the Spec.
     *
     * @param  array{lead: string}  $direction
     * @param  array<string, mixed>  $spec
     */
    public static function blurb(array $direction, array $spec): string
    {
        $category = $spec['category'] ?? 'Ring';
        $plural = in_array($category, ['Earrings', 'Cufflinks'], true);

        $parts = [];
        $stone = $spec['stone'] ?? null;
        if (! empty($spec['shape'])) {
            $parts[] = mb_strtolower($spec['shape']);
        }
        if (! empty($spec['gem'])) {
            $parts[] = mb_strtolower($spec['gem']);
        }
        if ($stone === 'No stone') {
            $parts[] = 'metal-only';
        } elseif ($stone !== null) {
            $parts[] = mb_strtolower($stone);
        }
        $parts[] = mb_strtolower($category);
        $object = implode(' ', $parts);
        if (! $plural) {
            $object = (preg_match('/^[aeiou]/i', $object) ? 'an ' : 'a ').$object;
        }

        $sentence = $direction['lead'].' — '.$object;
        if (! empty($spec['metal'])) {
            $sentence .= ' in '.mb_strtolower($spec['metal']);
        }
        $details = array_map(
            fn (string $d) => self::DETAIL_PHRASES[$d] ?? mb_strtolower($d),
            (array) ($spec['details'] ?? []),
        );
        if ($details !== []) {
            $last = array_pop($details);
            $sentence .= ' with '.($details === [] ? $last : implode(', ', $details).' and '.$last);
        }

        return $sentence.'.';
    }

    /**
     * Three name ideas: one from the style, one from the stone, one general.
     *
     * @param  array<string, mixed>  $spec
     * @return list<string>
     */
    public static function names(array $spec, string $seed = ''): array
    {
        $offset = abs(crc32($seed));
        $pick = function (array $pool, int $shift) use ($offset): string {
            return $pool[($offset + $shift) % count($pool)];
        };

        $names = [];
        $stylePool = self::NAME_POOLS['style'][$spec['style'] ?? 'Classic'] ?? self::NAME_POOLS['style']['Classic'];
        $names[] = $pick($stylePool, 0);

        $stonePool = self::NAME_POOLS['stone'][$spec['stone'] ?? ''] ?? null;
        if ($stonePool !== null) {
            $names[] = $pick($stonePool, 1);
        }

        foreach ([...self::NAME_POOLS['default'], ...$stylePool] as $fallback) {
            if (count($names) >= 3) {
                break;
            }
            if (! in_array($fallback, $names, true)) {
                $names[] = $fallback;
            }
        }

        return array_slice($names, 0, 3);
    }

    // ---------------------------------------------------------------- text bits

    /** The first words of a brief, cut at the title limit. */
    public static function titleFromBrief(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
        if (mb_strlen($text) <= self::TITLE_MAX_LENGTH) {
            return $text;
        }

        // Whole words and no "…": the title is a name the person can edit and keep as it is.
        $cut = mb_substr($text, 0, self::TITLE_MAX_LENGTH + 1);
        $space = mb_strrpos($cut, ' ');
        $cut = $space !== false && $space >= 10 ? mb_substr($cut, 0, $space) : mb_substr($text, 0, self::TITLE_MAX_LENGTH);

        return rtrim($cut, " \t,.;:-");
    }

    /** A piece name the person chose: plain text, one line, within the limit. */
    public static function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', str_replace(['<', '>'], '', strip_tags($name))) ?? '');

        return mb_substr($name, 0, self::NAME_MAX_LENGTH);
    }

    /** What a version says it changed: the person's own words, trimmed. */
    public static function noteFromInstruction(string $instruction, int $limit = 90): string
    {
        $note = trim(preg_replace('/\s+/', ' ', strip_tags($instruction)) ?? '');
        $note = rtrim($note, " .!?\t");
        if (mb_strlen($note) > $limit) {
            $note = rtrim(mb_substr($note, 0, $limit - 1), ' ,;:-').'…';
        }

        return $note;
    }

    // --------------------------------------------------------------- generation

    /**
     * The Spec's materials with the studio defaults (14K yellow gold, a diamond) filled in.
     * Shared by image generation and the materials panel so the image and the panel agree.
     *
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    public static function materialsFromSpec(array $spec): array
    {
        $metal = $spec['metal'] ?? 'Yellow gold';
        $color = match (true) {
            str_starts_with($metal, 'Rose') => 'rose',
            str_starts_with($metal, 'White') => 'white',
            default => 'yellow',
        };

        $family = 'gold';
        $plating = 'none';
        if ($metal === 'Platinum') {
            $family = 'platinum';
        } elseif ($metal === 'Silver') {
            $family = 'silver';
        } elseif (str_contains($metal, 'plated')) {
            $family = 'gold-plated';
            $plating = $color;
        }

        $stoneFamily = match ($spec['stone'] ?? null) {
            'Moissanite' => 'moissanite',
            'Sapphire' => 'sapphire',
            'No stone' => 'none',
            default => 'diamond',
        };

        $shape = $spec['shape'] ?? 'Round';
        // Details that put small stones around or beside the centre: the panel starts with them on.
        $sideStones = $stoneFamily !== 'none' && array_intersect(
            (array) ($spec['details'] ?? []),
            ['Hidden halo', 'Halo', 'Pavé band', 'Side stones', 'Three stone', 'Cluster'],
        ) !== [];

        return [
            'metalFamily' => $family,
            'goldColor' => $color,
            'goldPlating' => $plating,
            'karat' => '14K',
            'stoneFamily' => $stoneFamily,
            'stoneShape' => $shape === 'Emerald cut' ? 'Emerald' : $shape,
            'gem' => $spec['gem'] ?? null,
            'carat' => 1,
            'stoneQuality' => 'Premium',
            'sideStones' => $sideStones,
        ];
    }

    /**
     * Image-generation fields for a set of materials (the client's materials snapshot).
     *
     * @param  array<string, mixed>  $materials
     * @return array<string, mixed>
     */
    public static function payloadFromMaterials(array $materials): array
    {
        $family = (string) ($materials['metalFamily'] ?? 'gold');
        $metalType = match ($family) {
            'platinum' => 'platinum',
            'silver', 'gold-plated' => 'silver',
            default => 'gold',
        };

        $stoneFamily = (string) ($materials['stoneFamily'] ?? 'diamond');
        $stoneType = in_array($stoneFamily, ['diamond', 'moissanite', 'sapphire'], true) ? $stoneFamily : 'none';
        $carat = max(0.0, min(10.0, (float) ($materials['carat'] ?? 1)));
        $color = in_array($materials['goldColor'] ?? null, ['rose', 'yellow', 'white'], true) ? $materials['goldColor'] : 'yellow';
        $plating = in_array($materials['goldPlating'] ?? null, ['rose', 'yellow', 'white'], true) ? $materials['goldPlating'] : 'none';
        $karat = in_array($materials['karat'] ?? null, ['10K', '14K', '18K'], true) ? $materials['karat'] : '14K';
        $quality = strtolower((string) ($materials['stoneQuality'] ?? 'premium'));

        return [
            'metalType' => $metalType,
            'goldType' => $color,
            'goldKarat' => $karat,
            'goldPlating' => $metalType === 'silver' ? $plating : 'none',
            'stoneType' => $stoneType,
            'diamondShape' => (string) ($materials['stoneShape'] ?? 'Round'),
            'quality' => in_array($quality, ['good', 'premium', 'excellent'], true) ? $quality : 'premium',
            'centerStoneCarat' => $stoneType === 'none' ? 0 : $carat,
            'totalCaratWeight' => $stoneType === 'none' ? 0 : $carat,
        ];
    }

    /**
     * Cleans a materials snapshot from the client down to the keys the studio understands.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function sanitizeMaterials(array $raw): array
    {
        $clean = [];
        $enums = [
            'metalFamily' => ['gold', 'platinum', 'silver', 'gold-plated'],
            'goldColor' => ['rose', 'yellow', 'white'],
            'goldPlating' => ['none', 'rose', 'yellow', 'white'],
            'karat' => ['10K', '14K', '18K'],
            'stoneFamily' => ['diamond', 'moissanite', 'sapphire', 'none'],
            'stoneQuality' => ['Good', 'Premium', 'Excellent'],
        ];
        foreach ($enums as $key => $allowed) {
            if (isset($raw[$key]) && in_array($raw[$key], $allowed, true)) {
                $clean[$key] = $raw[$key];
            }
        }
        if (isset($raw['stoneShape']) && is_string($raw['stoneShape']) && preg_match('/^[A-Za-z ]{3,16}$/', $raw['stoneShape'])) {
            $clean['stoneShape'] = $raw['stoneShape'];
        }
        if (isset($raw['stoneColourId']) && is_string($raw['stoneColourId']) && preg_match('/^[a-z\-]{3,24}$/', $raw['stoneColourId'])) {
            $clean['stoneColourId'] = $raw['stoneColourId'];
        }
        $gem = self::cleanGem($raw['gem'] ?? null);
        if ($gem !== null) {
            $clean['gem'] = $gem;
        }
        if (isset($raw['carat']) && is_numeric($raw['carat'])) {
            $clean['carat'] = round(max(0.05, min(10.0, (float) $raw['carat'])), 2);
        }

        foreach (['sideStones', 'sideStoneMatch'] as $key) {
            // Multipart uploads send booleans as "true"/"1".
            $flag = isset($raw[$key]) ? filter_var($raw[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;
            if ($flag !== null) {
                $clean[$key] = $flag;
            }
        }
        $sideEnums = [
            'sideStoneFamily' => ['diamond', 'moissanite', 'sapphire'],
            'sideStoneQuality' => ['Good', 'Premium', 'Excellent'],
        ];
        foreach ($sideEnums as $key => $allowed) {
            if (isset($raw[$key]) && in_array($raw[$key], $allowed, true)) {
                $clean[$key] = $raw[$key];
            }
        }
        if (isset($raw['sideStoneShape']) && is_string($raw['sideStoneShape']) && preg_match('/^[A-Za-z ]{3,16}$/', $raw['sideStoneShape'])) {
            $clean['sideStoneShape'] = $raw['sideStoneShape'];
        }
        if (isset($raw['sideStoneColourId']) && is_string($raw['sideStoneColourId']) && preg_match('/^[a-z\-]{3,24}$/', $raw['sideStoneColourId'])) {
            $clean['sideStoneColourId'] = $raw['sideStoneColourId'];
        }
        if (isset($raw['sideStoneCarat']) && is_numeric($raw['sideStoneCarat'])) {
            $clean['sideStoneCarat'] = round(max(0.05, min(10.0, (float) $raw['sideStoneCarat'])), 2);
        }

        return $clean;
    }

    /**
     * "Update design" as an edit of the image on show: it names only what moved in the panel,
     * so the image model changes the stones (or metal) and leaves the piece itself alone.
     *
     * @param  array<string, mixed>  $before  The materials the image on show was rendered with.
     * @param  array<string, mixed>  $after
     * @return array{0: string, 1: string} The image-model instruction, and the version's note.
     */
    public static function materialsEdit(array $before, array $after, string $piece = 'piece'): array
    {
        $metal = self::metalWords($after);
        $metalChanged = $metal !== self::metalWords($before);
        $family = (string) ($after['stoneFamily'] ?? 'diamond');
        $familyBefore = (string) ($before['stoneFamily'] ?? 'diamond');
        $shape = mb_strtolower((string) ($after['stoneShape'] ?? 'Round'));
        $colour = self::colourWords($after);
        $carat = self::caratOf($after);
        $caratChanged = abs($carat - self::caratOf($before)) >= 0.01;
        $caratText = rtrim(rtrim(number_format($carat, 2, '.', ''), '0'), '.');
        $stone = self::withArticle(($caratChanged ? "{$caratText} ct " : '')."{$shape}-cut {$colour} {$family}");

        $changes = [];
        if ($metalChanged) {
            $changes[] = "Change all of the metal (band, setting and prongs) to {$metal}.";
        }
        $side = self::sideOf($after);
        $sideBefore = self::sideOf($before);
        $ownSideStones = $side !== null && ! $side['match'];
        $centreRecoloursSides = false;

        $stoneChanges = [];
        if ($family === 'none') {
            if ($familyBefore !== 'none') {
                $stoneChanges[] = 'Remove the centre stone and close its setting with smooth polished metal.';
            }
        } elseif ($familyBefore === 'none') {
            $stoneChanges[] = "Set {$stone} as the centre stone, in a setting that suits the piece.";
        } else {
            if ($family !== $familyBefore || $colour !== self::colourWords($before)) {
                $centreRecoloursSides = ! $ownSideStones;
                $stoneChanges[] = $ownSideStones
                    ? "Change the centre stone to {$colour} {$family}."
                    : "Change the centre stone and any side stones to {$colour} {$family}.";
            }
            if ($shape !== mb_strtolower((string) ($before['stoneShape'] ?? 'Round'))) {
                $stoneChanges[] = 'Recut the centre stone as '.self::withArticle($shape).' cut, reshaping only the prongs, '
                    .'bezel or halo directly around it so they fit. The side stones keep their own cut.';
            }
            if ($caratChanged) {
                $stoneChanges[] = 'Make the centre stone '.($carat > self::caratOf($before) ? 'larger' : 'smaller')
                    ." (about {$caratText} ct), resizing only the prongs, bezel or halo that hold it.";
            }
        }
        array_push($changes, ...$stoneChanges);

        // Only snapshots that record side stones can say whether they moved.
        $sideChanges = [];
        $sideKnown = array_key_exists('sideStones', $before) && array_key_exists('sideStones', $after);
        if ($sideKnown && $side === null && $sideBefore !== null) {
            $sideChanges[] = 'Remove the side stones and finish where they sat in smooth polished metal.';
        } elseif ($sideKnown && $side !== null && $sideBefore === null) {
            $sideChanges[] = 'Add small '.self::sideWords($side).' beside the centre stone or along the band, in a setting that suits the piece.';
        } elseif ($sideKnown && $side !== null && $sideBefore !== null) {
            $sideStoneWords = "{$side['colour']} {$side['family']}";
            if ($sideStoneWords !== "{$sideBefore['colour']} {$sideBefore['family']}" && ! $centreRecoloursSides) {
                $sideChanges[] = "Change the side stones to {$sideStoneWords}.";
            }
            // Matched side stones keep their own cut when the centre is recut (see the recut line above).
            if ($ownSideStones && $side['shape'] !== $sideBefore['shape']) {
                $sideChanges[] = 'Recut the side stones as '.self::withArticle($side['shape']).' cut, keeping their positions.';
            }
            if (abs($side['carat'] - $sideBefore['carat']) >= 0.01) {
                $sideChanges[] = 'Make the side stones '.($side['carat'] > $sideBefore['carat'] ? 'larger' : 'smaller')
                    .' (about '.self::caratText($side['carat']).' ct in total), keeping their positions.';
            }
        }
        array_push($changes, ...$sideChanges);

        if ($changes === []) {
            $changes[] = $family === 'none'
                ? "Show the piece in {$metal} with no centre stone."
                : "Show the centre stone as {$stone} and the metal as {$metal}.";
        }

        $keep = [
            'the shape, width and profile of the band or chain and every detail on it',
            'the setting style and gallery',
        ];
        if ($sideChanges === []) {
            $keep[] = 'the number, size and positions of the side stones';
        }
        if (! $metalChanged) {
            $keep[] = 'the '.self::metalWords($before).' colour and finish';
        }
        if ($stoneChanges === [] && $sideChanges === []) {
            $keep[] = 'every stone';
        } elseif ($stoneChanges === []) {
            $keep[] = 'the centre stone';
        }
        $keep[] = 'the proportions, camera angle, framing, background and lighting';

        $instruction = "Using the provided photo of the {$piece}, change only the following:\n- ".implode("\n- ", $changes)
            ."\nKeep everything else exactly as it is in the photo: ".implode('; ', $keep).'. '
            .'If the photo shows a pair, make the same change to both. This is a retouch of this exact piece, not a new design.';

        $removed = $family === 'none' && $familyBefore !== 'none';
        $sideRemoved = $sideChanges !== [] && $side === null;
        $parts = array_values(array_filter([
            $metalChanged ? $metal : null,
            $stoneChanges !== [] && ! $removed ? $stone : null,
            $sideChanges !== [] && $side !== null ? self::sideWords($side) : null,
        ]));
        $note = match (true) {
            $removed => $metalChanged ? "updated to {$metal} with no center stone" : 'center stone removed',
            $sideRemoved && $parts === [] => 'side stones removed',
            $parts === [] => 'materials updated',
            default => 'updated to '.implode(' with ', $parts).($sideRemoved ? ', no side stones' : ''),
        };

        return [$instruction, $note];
    }

    /**
     * When the message only asks to see the piece on show from another angle ("top down angle of
     * this ring"), the view it asks for, else null. Any word beyond the view (a change, a version) means null.
     */
    public static function viewOnly(string $text): ?string
    {
        $lower = self::viewText($text);
        $view = self::viewAsked($lower);
        if ($view === null) {
            return null;
        }

        $patterns = array_merge(...array_values(self::VIEW_PHRASES), ...array_values(self::VIEW_FROM));
        $rest = preg_replace(self::anyPhrase([...$patterns, ...self::VIEW_ANY]), ' ', $lower) ?? $lower;
        foreach (preg_split("/[^a-z0-9']+/", $rest, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (! in_array($word, self::VIEW_FILLER, true)) {
                return null;
            }
        }

        return $view;
    }

    /** The view a message asks for ("top down angle", "how does it look from the side"), else null. */
    public static function viewAsked(string $text): ?string
    {
        $lower = self::viewText($text);
        foreach (self::VIEW_PHRASES as $view => $patterns) {
            if (preg_match(self::anyPhrase($patterns), $lower)) {
                return $view;
            }
        }
        // "From the top" is a view only next to a seeing word: "remove the stone from the top" is a change.
        if (preg_match('/\b(?:show|see|view|look|looks|looking|angle|shot|photo|picture|image|render|perspective|seen)\b/', $lower)) {
            foreach (self::VIEW_FROM as $view => $patterns) {
                if (preg_match(self::anyPhrase($patterns), $lower)) {
                    return $view;
                }
            }
        }

        return preg_match(self::anyPhrase(self::VIEW_ANY), $lower) ? 'another' : null;
    }

    /**
     * The edit that shows the same piece from another angle: the camera moves, the piece does not.
     *
     * @return array{0: string, 1: string} the instruction and the version note
     */
    public static function viewEdit(?string $view, string $piece = 'piece'): array
    {
        [$note, $camera] = self::VIEWS[$view ?? 'another'] ?? self::VIEWS['another'];

        $instruction = "Using the provided photo of the {$piece}, show the same {$piece} {$camera}. Only the camera viewpoint changes.\n"
            .'Keep the piece exactly as it is: the shape, width and profile of the band or chain and every detail on it; '
            .'the setting style and gallery; the number, cut, size, colour and positions of every stone; the metal colour and finish. '
            .'Keep the same plain background and soft studio lighting. Draw any part the photo does not show so it matches the parts it does. '
            .'If the photo shows a pair, show both from this view. This is the same piece seen from another angle, not a new design.';

        return [$instruction, $note];
    }

    private static function viewText(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }

    /**
     * @param  list<string>  $patterns
     */
    private static function anyPhrase(array $patterns): string
    {
        return '/\b(?:'.implode('|', $patterns).')(?![a-z])/u';
    }

    /**
     * @param  array<string, mixed>  $materials
     */
    private static function metalWords(array $materials): string
    {
        return match ($materials['metalFamily'] ?? 'gold') {
            'platinum' => 'platinum',
            'silver' => 'sterling silver',
            'gold-plated' => (in_array($materials['goldPlating'] ?? null, ['rose', 'white'], true) ? $materials['goldPlating'] : 'yellow')
                .' gold plated sterling silver',
            default => (in_array($materials['goldColor'] ?? null, ['rose', 'white'], true) ? $materials['goldColor'] : 'yellow').' gold',
        };
    }

    /**
     * @param  array<string, mixed>  $materials
     */
    private static function colourWords(array $materials): string
    {
        $id = $materials['stoneColourId'] ?? null;
        if (is_string($id) && $id !== '') {
            return self::ATELIER_COLOURS[$id] ?? str_replace('-', ' ', $id);
        }
        $gem = $materials['gem'] ?? null;
        if (is_string($gem) && $gem !== '') {
            return mb_strtolower($gem);
        }

        return ($materials['stoneFamily'] ?? 'diamond') === 'sapphire' ? 'royal blue' : 'colorless';
    }

    /**
     * @param  array<string, mixed>  $materials
     */
    private static function caratOf(array $materials): float
    {
        return is_numeric($materials['carat'] ?? null) ? (float) $materials['carat'] : 1.0;
    }

    private static function caratText(float $carat): string
    {
        return rtrim(rtrim(number_format($carat, 2, '.', ''), '0'), '.');
    }

    /**
     * The side stones of a snapshot, or null when it has none. Matched side stones follow the centre stone.
     *
     * @param  array<string, mixed>  $materials
     * @return array{match: bool, family: string, colour: string, shape: string, carat: float}|null
     */
    private static function sideOf(array $materials): ?array
    {
        if (($materials['sideStones'] ?? false) !== true) {
            return null;
        }
        $centre = (string) ($materials['stoneFamily'] ?? 'diamond');
        $match = ($materials['sideStoneMatch'] ?? true) !== false;
        $carat = is_numeric($materials['sideStoneCarat'] ?? null) ? (float) $materials['sideStoneCarat'] : 0.3;

        if ($match) {
            $none = $centre === 'none';

            return [
                'match' => true,
                'family' => $none ? 'diamond' : $centre,
                'colour' => $none ? 'colorless' : self::colourWords($materials),
                'shape' => $none ? 'round' : mb_strtolower((string) ($materials['stoneShape'] ?? 'Round')),
                'carat' => $carat,
            ];
        }

        $family = (string) ($materials['sideStoneFamily'] ?? 'diamond');
        $colourId = $materials['sideStoneColourId'] ?? null;

        return [
            'match' => false,
            'family' => $family,
            'colour' => is_string($colourId) && $colourId !== ''
                ? (self::ATELIER_COLOURS[$colourId] ?? str_replace('-', ' ', $colourId))
                : ($family === 'sapphire' ? 'royal blue' : 'colorless'),
            'shape' => mb_strtolower((string) ($materials['sideStoneShape'] ?? 'Round')),
            'carat' => $carat,
        ];
    }

    /**
     * @param  array{family: string, colour: string, shape: string, carat: float}  $side
     */
    private static function sideWords(array $side): string
    {
        return self::caratText($side['carat'])." ct {$side['shape']}-cut {$side['colour']} {$side['family']} side stones";
    }

    private static function withArticle(string $words): string
    {
        return (preg_match('/^[aeiou8]/i', $words) ? 'an ' : 'a ').$words;
    }

    /**
     * Free text for the image prompt's design details, built from the Spec and the person's own words.
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $materials
     */
    public static function designDescription(array $spec, string $brief, ?string $directionPrompt = null, ?string $hint = null, array $materials = []): string
    {
        $lines = [];
        $lines[] = 'Piece: '.($spec['category'] ?? 'Ring').'.';
        if (! empty($spec['style'])) {
            $lines[] = 'Style: '.$spec['style'].'.';
        }
        if (! empty($spec['occasion'])) {
            $lines[] = 'Occasion: '.$spec['occasion'].'.';
        }
        if (! empty($spec['details'])) {
            $lines[] = 'Details: '.implode(', ', $spec['details']).'.';
        }
        $gem = $materials['gem'] ?? $spec['gem'] ?? null;
        if ($gem) {
            $lines[] = 'Stone colour: '.$gem.'.';
        }
        if (($spec['stone'] ?? null) === 'No stone') {
            $lines[] = 'No stones: polished metal only.';
        }
        $brief = trim($brief);
        if ($brief !== '') {
            $lines[] = "The customer's own words: ".$brief;
        }
        if ($directionPrompt) {
            $lines[] = $directionPrompt;
        }
        if ($hint) {
            $lines[] = $hint;
        }

        return implode("\n", $lines);
    }

    /**
     * The metal and centre stone of a materials snapshot in words, for example "14K rose gold"
     * and "1.5 ct oval-cut colorless diamond". The stone is null for metal-only pieces.
     *
     * @param  array<string, mixed>  $materials
     * @return array{metal: string, stone: ?string, side: ?string}
     */
    public static function materialWords(array $materials): array
    {
        $metal = self::metalWords($materials);
        if (($materials['metalFamily'] ?? 'gold') === 'gold') {
            $karat = in_array($materials['karat'] ?? null, ['10K', '14K', '18K'], true) ? $materials['karat'] : '14K';
            $metal = $karat.' '.$metal;
        }

        $side = self::sideOf($materials);
        $sideText = $side === null ? null : self::sideWords($side);
        $family = (string) ($materials['stoneFamily'] ?? 'diamond');
        if ($family === 'none') {
            return ['metal' => $metal, 'stone' => null, 'side' => $sideText];
        }
        $carat = self::caratText(self::caratOf($materials));
        $shape = mb_strtolower((string) ($materials['stoneShape'] ?? 'Round'));

        return ['metal' => $metal, 'stone' => "{$carat} ct {$shape}-cut ".self::colourWords($materials)." {$family}", 'side' => $sideText];
    }

    /**
     * A product description built from the Spec and the final materials, used when no model
     * answers. It says what the piece is and what it is made of, never the person's own words.
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $materials
     */
    public static function productDescription(array $spec, array $materials, ?string $directionKey = null): string
    {
        $category = (string) ($spec['category'] ?? 'Ring');
        $plural = in_array($category, ['Earrings', 'Cufflinks'], true);
        $words = self::materialWords($materials);

        $piece = trim((self::STYLE_WORDS[$spec['style'] ?? ''] ?? '').' '.mb_strtolower($category));
        $piece = ucfirst($plural ? $piece : self::withArticle($piece));
        $sentences = [$words['stone'] === null
            ? "{$piece} in polished {$words['metal']}."
            : "{$piece} in {$words['metal']}, ".($plural ? 'each set' : 'set').' with '.self::withArticle($words['stone']).'.'];
        if ($words['side'] !== null) {
            $sentences[] = 'Accented with '.$words['side'].'.';
        }

        $details = array_map(
            fn (string $d) => self::DETAIL_PHRASES[$d] ?? mb_strtolower($d),
            (array) ($spec['details'] ?? []),
        );
        if ($details !== []) {
            $last = array_pop($details);
            $sentences[] = 'Finished with '.($details === [] ? $last : implode(', ', $details).' and '.$last).'.';
        }

        foreach (self::DIRECTIONS as $direction) {
            if ($direction['key'] === $directionKey) {
                $sentences[] = $direction['lead'].'.';
            }
        }
        $sentences[] = 'Made to order by Takshila’s jewelers.';

        return implode(' ', $sentences);
    }

    // ---------------------------------------------------------------------- FAQ

    /** Views of the piece on show a person can ask for: [version note, where the camera is]. */
    private const VIEWS = [
        'top' => ['top-down view', 'from directly above, looking straight down (a top-down view)'],
        'side' => ['side view', 'from the side, in profile, with the camera level with it'],
        'back' => ['back view', 'from behind, showing the back'],
        'below' => ['view from below', 'from below, showing the underside'],
        'front' => ['front view', 'straight on from the front'],
        'angle' => ['three-quarter view', 'from a three-quarter angle, about 45 degrees to one side and a little above'],
        'close' => ['close-up', 'in a close-up that fills the frame with the centre stone or main detail'],
        'another' => ['another angle', 'from a clearly different camera angle than the photo, such as a three-quarter view from a little above'],
    ];

    /** Phrases (regex, lowercase ASCII) that ask for a view on their own. */
    private const VIEW_PHRASES = [
        'top' => ['top[\s-]*down', 'top[\s-]*(?:view|angle|shot|perspective)', "bird(?:'?s)?[\s-]*eye", 'overhead', 'aerial', 'plan view', 'face[\s-]*up'],
        'side' => ['side[\s-]*(?:view|angle|shot|perspective|profile|on)', 'profile[\s-]*(?:view|angle|shot)', 'in profile'],
        'back' => ['(?:back|rear)[\s-]*(?:view|angle|shot)'],
        'below' => ['(?:bottom|underside)[\s-]*(?:view|angle|shot)', 'under[\s-]*side', "worm(?:'?s)?[\s-]*eye"],
        'front' => ['front[\s-]*(?:view|angle|shot|on)', 'face[\s-]*on', 'head[\s-]*on', 'straight[\s-]*on'],
        'angle' => ['three[\s-]*quarters?(?:[\s-]*(?:view|angle|shot))?', '3\/4(?:[\s-]*(?:view|angle|shot))?', '45[\s-]*degrees?[\s-]*(?:view|angle)', 'isometric', 'angled[\s-]*(?:view|shot)'],
        'close' => ['close[\s-]*up', 'zoom(?:ed)?[\s-]*in', 'macro', 'detail[\s-]*(?:view|shot)'],
    ];

    /** Directions that are a view only next to a seeing word. */
    private const VIEW_FROM = [
        'top' => ['from (?:the )?(?:top|above)', 'looking down'],
        'side' => ['from (?:the |one )?side'],
        'back' => ['from (?:the )?back', 'from behind'],
        'below' => ['from (?:below|beneath|underneath|under|the bottom)'],
        'front' => ['from (?:the )?front'],
    ];

    /** "Another angle", "rotate it": a view, but not which one. */
    private const VIEW_ANY = [
        '(?:another|different|other|new|second|more|all)[\s-]*(?:camera[\s-]*)?(?:angles?|views?|perspectives?)',
        'rotated?',
        'turn(?:ed)?[\s-]*(?:it[\s-]*)?(?:around|over)',
    ];

    /** Words a view request may carry besides the view: "can you show me the top view of this ring please". */
    private const VIEW_FILLER = [
        'a', 'an', 'the', 'this', 'that', 'these', 'those', 'it', 'its', "it's", 'them', 'me', 'us', 'my', 'our', 'i', 'we', 'you',
        'please', 'pls', 'plz', 'can', 'could', 'would', 'will', 'may', 'show', 'see', 'view', 'look', 'looks', 'looking', 'like',
        'let', 'lets', "let's", 'give', 'get', 'make', 'do', 'does', 'how', 'what', 'is', 'be', 'from', 'of', 'in', 'on', 'at', 'to',
        'as', 'and', 'just', 'now', 'also', 'again', 'too', 'angle', 'shot', 'perspective', 'picture', 'photo', 'image', 'render',
        'seen', 'want', 'id', "i'd", 'love', 'need', 'try', 'thanks', 'thank', 'one', 'version', 'piece', 'design', 'same', 'exact',
        'camera', 'ring', 'rings', 'band', 'earring', 'earrings', 'stud', 'studs', 'hoop', 'hoops', 'necklace', 'chain', 'pendant',
        'bracelet', 'bangle', 'anklet', 'brooch', 'cufflink', 'cufflinks', 'charm', 'pair', 'jewellery', 'jewelry', 'stone', 'stones',
        'setting',
    ];

    /**
     * Short answers to the questions people ask mid-design, so a question costs no image and
     * works without the text model. Each entry: [words that name the topic, answer].
     * Facts follow docs/faq/build-process-and-customer-faq.md (agentic-sdlc); keep them in step.
     */
    private const FAQ = [
        [
            ['durable', 'durability', 'scratch', 'everyday', 'hard', 'hardness', 'last', 'tough'],
            'All our stones are made for everyday wear. Diamond is the hardest (10 on the Mohs scale), moissanite is close behind at 9.25 and sapphire is 9. For the metal, 14K gold is a little tougher than 18K, and platinum is the hardest-wearing.',
        ],
        [
            ['lab grown', 'lab-grown', 'lab diamond', 'real diamond', 'mined'],
            'Our diamonds are lab-grown: physically, chemically and optically the same as mined diamonds, graded the same way, and certified. They are simply made above ground.',
        ],
        [
            ['ring size', 'what size', 'my size', 'measure', 'sizing', 'resize', 'too small', 'too big'],
            'Choose the ring size in the design panel; the size guide there shows how to measure at home. If it doesn\'t fit, one resize or small adjustment is free within 60 days of delivery.',
        ],
        [
            ['deliver', 'delivery', 'shipping', 'ship', 'arrive', 'how long', 'when will', 'dispatch'],
            'Every piece is made to order. Once you approve the final CAD it usually takes 3 to 5 weeks to dispatch, depending on the design and the stones, and it ships insured and tracked, signed for on delivery.',
        ],
        [
            ['slim finger', 'thin finger', 'short finger', 'small hand', 'petite', 'wide finger', 'long finger', 'suit my', 'suits my', 'flatter'],
            'Elongated stones (oval, pear, marquise) on a slim band make fingers look longer and slimmer. Wider bands and round or cushion stones suit longer fingers. Tell me which way you lean and I\'ll design it.',
        ],
        [
            ['14k or 18k', '18k or 14k', '14k vs', '18k vs', 'difference between', 'which metal', 'which gold', 'silver or gold', 'platinum or gold'],
            '18K gold has a richer colour; 14K is a little harder and lighter on the budget. Platinum is naturally white and the most durable. Sterling silver, plain or gold-plated, is the most affordable.',
        ],
        [
            ['clean', 'care for', 'look after', 'polish', 'tarnish'],
            'Warm water, a drop of mild soap and a soft brush keep any piece bright. Take it off for swimming, the gym and cleaning products. Silver can tarnish over time; a polishing cloth brings it back.',
        ],
        [
            ['warranty', 'guarantee', 'return', 'broken', 'repair'],
            'Every piece has a craftsmanship warranty against manufacturing defects, and one resize or minor adjustment is free within 60 days of delivery. Pieces are made to order, so check the made-to-order policy before buying.',
        ],
    ];

    /**
     * The pack's answer when the text is a question about one of the FAQ topics, else null.
     * "Can you make it in rose gold?" is a design request, not a question for this list.
     */
    public static function faqAnswer(string $text): ?string
    {
        $lower = mb_strtolower(trim(Str::ascii($text)));
        $question = str_ends_with($lower, '?')
            || (bool) preg_match('/^(?:is|are|can|could|how|what|which|when|where|why|do|does|will|would|should|tell me)\b/u', $lower);
        if (! $question) {
            return null;
        }
        foreach (self::FAQ as [$words, $answer]) {
            foreach ($words as $word) {
                if (str_contains($lower, $word)) {
                    return $answer;
                }
            }
        }

        return null;
    }

    // ------------------------------------------------------------ rules fallback

    /**
     * Reads a message without a model, with the pack's keyword table. Used only when no model
     * is reachable, so the chat never goes blank. Returns the same patch shape the model does.
     *
     * @return array{spec: array<string, string>, details_add: list<string>, details_remove: list<string>}
     */
    public static function parseWithRules(string $text): array
    {
        $lower = mb_strtolower(Str::ascii($text));
        $spec = [];

        $category = null;
        $bestLength = 0;
        foreach (self::KEYWORDS['category'] as [$label, $words]) {
            foreach ($words as $word) {
                if (self::hasWord($lower, $word) && mb_strlen($word) > $bestLength) {
                    $category = $label;
                    $bestLength = mb_strlen($word);
                }
            }
        }
        if ($category !== null) {
            $spec['category'] = $category;
        }

        if ($shape = self::firstMatch($lower, 'shape')) {
            $spec['shape'] = $shape;
        }

        // "emerald cut" is a shape; "emerald" alone is a stone.
        $forStone = preg_replace('/emerald\s*cut/', '', $lower) ?? $lower;
        if ($stone = self::firstMatch($forStone, 'stone')) {
            $spec['stone'] = $stone;
        }
        if (preg_match('/\b([a-z]+)\s+(?:sapphire|moissanite)s?\b/', $forStone, $m) && in_array($m[1], self::GEM_COLOURS, true)) {
            $spec['gem'] = ucfirst($m[1]);
        } elseif (self::hasWord($forStone, 'ruby')) {
            $spec['gem'] = 'Red';
        } elseif (self::hasWord($forStone, 'emerald')) {
            $spec['gem'] = 'Green';
        }

        foreach (['metal', 'style', 'occasion'] as $field) {
            if ($value = self::firstMatch($lower, $field)) {
                $spec[$field] = $value;
            }
        }

        $details = [];
        foreach (self::KEYWORDS['details'] as [$label, $words]) {
            foreach ($words as $word) {
                if (self::hasWord($lower, $word)) {
                    $details[] = $label;
                    break;
                }
            }
        }
        if (in_array('Hidden halo', $details, true)) {
            $details = array_values(array_diff($details, ['Halo']));
        }

        return ['spec' => $spec, 'details_add' => $details, 'details_remove' => []];
    }

    private static function firstMatch(string $lower, string $field): ?string
    {
        foreach (self::KEYWORDS[$field] as [$label, $words]) {
            foreach ($words as $word) {
                if (self::hasWord($lower, str_replace('-', ' ', $word))) {
                    return $label;
                }
            }
        }

        return null;
    }

    /** Whole-word match that tolerates a plural, so "ring" matches "rings" but never "earring". */
    private static function hasWord(string $haystack, string $word): bool
    {
        $haystack = str_replace('-', ' ', $haystack);

        return (bool) preg_match('/\b'.preg_quote($word, '/').'(?:s|es)?\b/u', $haystack);
    }
}
