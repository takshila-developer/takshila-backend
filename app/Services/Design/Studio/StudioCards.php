<?php

namespace App\Services\Design\Studio;

/**
 * Every assistant reply is a card: the model fills data, the studio builds the card, and the
 * card decides how it looks and what can be tapped. All wording shown to the person is here.
 */
final class StudioCards
{
    /**
     * @param  array<string, mixed>  $spec
     * @param  ?string  $reply  a checked line from the model (StudioReply), used before the template's lead-in
     * @return array<string, mixed>
     */
    public static function understand(array $spec, bool $vague, bool $hasReference = false, ?string $refusal = null, ?string $reply = null): array
    {
        if ($refusal !== null) {
            return [
                'type' => 'understand',
                'text' => StudioPack::refusalText($refusal),
                'tags' => [],
                'vague' => true,
                'refused' => $refusal,
            ];
        }

        $tags = StudioPack::tags($spec);
        $text = match (true) {
            $reply !== null && ! $vague => $reply.' I have everything I need to start.',
            $reply !== null => $reply.' A couple of quick questions will help me get it just right.',
            ! $vague => 'Lovely, I have everything I need to start.',
            $tags !== [] => 'Here’s what I’ve got so far. A couple of quick questions will help me get it just right.',
            default => 'That’s a little open, so here are a few quick questions to get us started.',
        };
        if ($hasReference) {
            $text .= ' I’ll use your reference as the starting point for the shape and proportions.';
        }

        return ['type' => 'understand', 'text' => $text, 'tags' => $tags, 'vague' => $vague];
    }

    /**
     * @param  list<array{key: string, prompt: string, options: list<string>}>  $questions
     * @return array<string, mixed>
     */
    public static function questions(array $questions): array
    {
        return [
            'type' => 'questions',
            'text' => 'A few quick questions so the directions feel like yours. Tap an answer, or skip.',
            'questions' => $questions,
            'answered' => null,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $directions
     * @return array<string, mixed>
     */
    public static function directions(int $round, array $directions, bool $fresh): array
    {
        $count = count($directions);
        $text = match (true) {
            $count === 0 => 'I couldn’t render directions this time.',
            $count < 3 => 'Here are the directions that came through. Choose the one that feels closest, or ask for three new ones.',
            $fresh => 'Happy to. Here are three fresh directions. Pick the one that feels closest.',
            default => 'Here are three directions. Choose the one that feels closest and we’ll refine it together.',
        };

        return ['type' => 'directions', 'text' => $text, 'round' => $round, 'directions' => $directions];
    }

    /**
     * @return array<string, mixed>
     */
    public static function version(string $label, string $note, ?string $imageUrl, int $candidateId, string $text): array
    {
        return [
            'type' => 'version',
            'text' => $text,
            'label' => $label,
            'note' => $note,
            'image_url' => $imageUrl,
            'candidate_id' => $candidateId,
        ];
    }

    public static function chosenText(string $title): string
    {
        return "Great choice. ‘{$title}’ is now your v1. Tell me anything you’d like to change (the band, the stone, the setting, the size) and I’ll make a new version each time. When it feels right, finalize materials.";
    }

    public static function switchedText(string $title): string
    {
        return "Switched to ‘{$title}’. You’re back on v1 of this direction. Ask for a change anytime.";
    }

    public static function revertedText(string $label): string
    {
        return "Back to {$label}, as it was. Tell me what you’d like to change next.";
    }

    /**
     * The answer to a question asked mid-design. No image is made and the design is unchanged.
     *
     * @return array<string, mixed>
     */
    public static function answer(?string $text): array
    {
        return [
            'type' => 'answer',
            'text' => ($text !== null && trim($text) !== '')
                ? $text
                : 'Good question. Our team can answer that in detail through Contact us. Meanwhile, tell me anything you’d like to change in the design.',
        ];
    }

    public static function editedText(string $label, string $note): string
    {
        return "Here’s {$label}: {$note}. Everything else is kept as it was.";
    }

    public static function remixText(string $title, ?string $by): string
    {
        $by = trim((string) $by);

        return $by !== ''
            ? "You’re customising {$title} by {$by}. Tell me what to change and I’ll make a new version — {$by} is credited on every sale."
            : "You’re customising {$title}. Tell me what to change and I’ll make a new version.";
    }

    /**
     * @param  list<string>  $suggestions
     * @return array<string, mixed>
     */
    public static function name(array $suggestions): array
    {
        return [
            'type' => 'name',
            'text' => 'Every piece deserves a name. Pick one, or give it your own. You can rename it any time.',
            'suggestions' => $suggestions,
            'max_length' => StudioPack::NAME_MAX_LENGTH,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function materials(): array
    {
        return [
            'type' => 'materials',
            'text' => 'Now the materials. Every design can be made in any metal and stone, and the price updates as you choose. → Choose them in the design panel.',
        ];
    }
}
