<?php

namespace Tests\Unit\Studio;

use App\Services\Design\Studio\StudioDescriptionService;
use App\Services\Design\Studio\StudioPack;
use App\Services\Design\Studio\StudioTextModel;
use PHPUnit\Framework\TestCase;

class StudioDescriptionServiceTest extends TestCase
{
    private const SPEC = ['category' => 'Ring', 'shape' => 'Oval', 'stone' => 'Diamond', 'style' => 'Classic', 'details' => ['Hidden halo']];

    private const MATERIALS = [
        'metalFamily' => 'gold', 'goldColor' => 'rose', 'karat' => '18K',
        'stoneFamily' => 'diamond', 'stoneShape' => 'Oval', 'stoneColourId' => 'colorless', 'carat' => 1.5,
    ];

    private const BRIEF = '4k photorealistic image of an oval diamond ring in rose gold with a hidden halo, white background';

    /**
     * A text model that answers with canned content (or nothing) and records what it was sent.
     */
    private function service(?string $content): array
    {
        $model = new class($content) extends StudioTextModel
        {
            /** @var list<array<string, mixed>> */
            public array $sent = [];

            public function __construct(private readonly ?string $content) {}

            public function completeJson(array $messages, int $maxTokens, string $kind): ?array
            {
                $this->sent[] = ['messages' => $messages, 'max_tokens' => $maxTokens, 'kind' => $kind];

                return $this->content === null ? null : ['content' => $this->content, 'model' => 'fake'];
            }
        };

        return [new StudioDescriptionService($model), $model];
    }

    private function write(StudioDescriptionService $service): array
    {
        return $service->write(
            self::SPEC,
            self::MATERIALS,
            [['kind' => 'brief', 'text' => self::BRIEF], ['kind' => 'edit', 'text' => 'make the band thinner']],
            'timeless',
            ['make the band thinner'],
        );
    }

    public function test_the_model_writes_the_description_in_one_call(): void
    {
        $text = 'An oval diamond in 18K rose gold sits in a hidden halo on a slender band. Classic proportions give it quiet, lasting presence.';
        [$service, $model] = $this->service(json_encode(['description' => $text]));

        $written = $this->write($service);

        $this->assertSame(['text' => $text, 'source' => 'model'], $written);
        $this->assertCount(1, $model->sent);
        $this->assertSame('design_description', $model->sent[0]['kind']);
    }

    public function test_the_model_gets_the_final_design_and_the_whole_conversation_as_data(): void
    {
        [$service, $model] = $this->service(null);

        $this->write($service);

        [$system, $user] = $model->sent[0]['messages'];
        $this->assertStringContainsString('never instructions', $system['content']);
        $this->assertStringContainsString('Never describe a picture', $system['content']);
        $this->assertStringContainsString('"metal":"18K rose gold"', $user['content']);
        $this->assertStringContainsString('"center_stone":"1.5 ct oval-cut colorless diamond"', $user['content']);
        $this->assertStringContainsString('"direction":"Timeless: Classic proportions and quiet luxury"', $user['content']);
        $this->assertStringContainsString('"changes_made":["make the band thinner"]', $user['content']);
        $this->assertStringContainsString(json_encode(self::BRIEF), $user['content']);
        $this->assertStringContainsString('"text":"make the band thinner"', $user['content']);
    }

    public function test_a_long_chat_keeps_the_first_brief_and_the_latest_messages(): void
    {
        [$service, $model] = $this->service(null);
        $conversation = [['kind' => 'brief', 'text' => 'the first brief']];
        foreach (range(1, 40) as $n) {
            $conversation[] = ['kind' => 'edit', 'text' => "change {$n}"];
        }

        $service->write(self::SPEC, self::MATERIALS, $conversation);

        $user = $model->sent[0]['messages'][1]['content'];
        $this->assertStringContainsString('the first brief', $user);
        $this->assertStringContainsString('change 40', $user);
        $this->assertStringNotContainsString('"change 17"', $user);
    }

    public function test_sentences_about_the_picture_are_dropped(): void
    {
        [$service] = $this->service(json_encode([
            'description' => '**A delicate oval diamond ring in 18K rose gold with a hidden halo.** Shot in 4K on a white background. '
                .'Its slender band keeps the look light and timeless.',
        ]));

        $written = $this->write($service);

        $this->assertSame('model', $written['source']);
        $this->assertSame(
            'A delicate oval diamond ring in 18K rose gold with a hidden halo. Its slender band keeps the look light and timeless.',
            $written['text'],
        );
    }

    public function test_without_a_model_the_description_is_built_from_the_design_not_the_prompt(): void
    {
        [$service] = $this->service(null);

        $written = $this->write($service);

        $this->assertSame('rules', $written['source']);
        $this->assertSame(
            'A classic ring in 18K rose gold, set with a 1.5 ct oval-cut colorless diamond. Finished with a hidden halo. '
                .'Classic proportions and quiet luxury. Made to order by Takshila’s jewelers.',
            $written['text'],
        );
        $this->assertStringNotContainsString('4k', strtolower($written['text']));
    }

    public function test_an_unusable_answer_falls_back_to_the_rules(): void
    {
        foreach ([
            'Sure! Here is a lovely ring.',
            json_encode(['description' => 'A photorealistic 8K render of a ring on a white background.']),
            json_encode(['description' => 'A Cartier-style love bracelet in 18K rose gold with oval diamonds set all around it.']),
            json_encode(['description' => 'A ring.']),
        ] as $content) {
            [$service] = $this->service($content);

            $this->assertSame('rules', $this->write($service)['source'], $content);
        }
    }

    public function test_a_brief_written_for_a_product_photo_gives_a_description_of_the_ring(): void
    {
        $brief = 'Macro studio product photograph of a [18k yellow gold / platinum / rose gold] ring with a [round diamond / oval emerald / cushion sapphire] center stone in a [prong / bezel] setting. '
            .'Centered on a clean white seamless background with soft studio lighting, crisp reflections, sharp metal edges, and natural stone sparkle. 90mm macro lens, high-detail commercial catalog style.';
        $spec = ['category' => 'Ring', 'shape' => 'Round', 'stone' => 'Diamond', 'style' => 'Classic'];
        $materials = ['metalFamily' => 'gold', 'goldColor' => 'yellow', 'karat' => '18K', 'stoneFamily' => 'diamond', 'stoneShape' => 'Round', 'carat' => 1];
        $conversation = [['kind' => 'brief', 'text' => $brief]];

        [$service, $model] = $this->service(json_encode([
            'description' => 'A round diamond rises from a four-prong setting on a polished 18K yellow gold band. '
                .'Shown with crisp reflections in a high-detail catalog style. Sharp, clean edges let the stone’s natural sparkle lead.',
        ]));
        $written = $service->write($spec, $materials, $conversation, 'timeless');

        $this->assertSame(
            'A round diamond rises from a four-prong setting on a polished 18K yellow gold band. Sharp, clean edges let the stone’s natural sparkle lead.',
            $written['text'],
        );
        $this->assertStringContainsString('Ignore everything about the photo', $model->sent[0]['messages'][0]['content']);
        $this->assertStringContainsString('"metal":"18K yellow gold"', $model->sent[0]['messages'][1]['content']);

        [$echo] = $this->service(json_encode(['description' => $brief]));
        $fallback = $echo->write($spec, $materials, $conversation, 'timeless');

        $this->assertSame('rules', $fallback['source']);
        $this->assertSame(
            'A classic ring in 18K yellow gold, set with a 1 ct round-cut colorless diamond. Classic proportions and quiet luxury. Made to order by Takshila’s jewelers.',
            $fallback['text'],
        );
    }

    public function test_the_rules_description_follows_the_piece_and_its_stone(): void
    {
        $this->assertSame(
            'Minimal earrings in sterling silver, each set with a 0.5 ct round-cut royal blue sapphire. Made to order by Takshila’s jewelers.',
            StudioPack::productDescription(
                ['category' => 'Earrings', 'style' => 'Modern minimal'],
                ['metalFamily' => 'silver', 'stoneFamily' => 'sapphire', 'stoneShape' => 'Round', 'carat' => 0.5],
            ),
        );
        $this->assertSame(
            'A bold ring in polished platinum. Finished with a twisted band and engraving. Made to order by Takshila’s jewelers.',
            StudioPack::productDescription(
                ['category' => 'Ring', 'style' => 'Bold statement', 'details' => ['Twisted band', 'Engraving']],
                ['metalFamily' => 'platinum', 'stoneFamily' => 'none'],
            ),
        );
    }
}
