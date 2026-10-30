<?php

namespace Tests\Unit\Studio;

use App\Services\Design\Studio\StudioPack;
use App\Services\Design\Studio\StudioTextModel;
use App\Services\Design\Studio\StudioUnderstandService;
use PHPUnit\Framework\TestCase;

class StudioUnderstandServiceTest extends TestCase
{
    /**
     * A text model that answers with canned JSON (or nothing) and records every call it is asked for.
     */
    private function service(?string $json): array
    {
        $model = new class($json) extends StudioTextModel
        {
            public int $calls = 0;

            /** @var list<array<string, mixed>> */
            public array $sent = [];

            public function __construct(private readonly ?string $json) {}

            public function completeJson(array $messages, int $maxTokens, string $kind): ?array
            {
                $this->calls++;
                $this->sent[] = ['messages' => $messages, 'max_tokens' => $maxTokens, 'kind' => $kind];

                return $this->json === null ? null : ['content' => $this->json, 'model' => 'fake'];
            }
        };

        return [new StudioUnderstandService($model), $model];
    }

    public function test_one_message_costs_exactly_one_model_call(): void
    {
        [$service, $model] = $this->service(json_encode([
            'in_scope' => true, 'refusal' => null,
            'spec' => ['category' => 'Ring', 'shape' => 'Oval', 'stone' => 'Diamond', 'metal' => 'Yellow gold'],
            'details_add' => ['Hidden halo'], 'details_remove' => [], 'choose' => null,
        ]));

        $reading = $service->read('An oval diamond ring in yellow gold with a hidden halo', [], 'describe');

        $this->assertSame(1, $model->calls);
        $this->assertSame('model', $reading->source);
        $this->assertSame('design_understand', $model->sent[0]['kind']);
        $this->assertLessThanOrEqual(300, $model->sent[0]['max_tokens']);
        $spec = StudioPack::applyPatch([], $reading->patch);
        $this->assertSame(['Ring', 'Oval diamond', 'Yellow gold', 'Hidden halo'], StudioPack::tags($spec));
    }

    public function test_the_prompt_carries_the_schema_the_known_spec_and_the_message_as_data(): void
    {
        [$service, $model] = $this->service('{}');

        $service->read('make it "platinum"', ['category' => 'Ring'], 'describe');

        [$system, $user] = $model->sent[0]['messages'];
        $this->assertSame('system', $system['role']);
        foreach (['Ring', 'Earrings', 'Emerald cut', 'Hidden halo', 'Platinum', 'Nature-inspired', 'Gift for her'] as $value) {
            $this->assertStringContainsString($value, $system['content']);
        }
        $this->assertStringContainsString('{"category":"Ring"}', $user['content']);
        $this->assertStringContainsString('"make it \"platinum\""', $user['content']);
    }

    public function test_only_the_direct_step_knows_about_choosing_a_direction(): void
    {
        [$service, $model] = $this->service('{}');
        $service->read('hello', [], 'describe');
        $service->read('hello', [], 'direct');

        $this->assertStringNotContainsString('Timeless, Modern and Signature', $model->sent[0]['messages'][0]['content']);
        $this->assertStringContainsString('Timeless, Modern and Signature', $model->sent[1]['messages'][0]['content']);
    }

    public function test_choosing_a_direction_is_read_from_the_model(): void
    {
        [$service] = $this->service('{"in_scope":true,"spec":{},"details_add":[],"details_remove":[],"choose":"Modern"}');

        $this->assertSame('modern', $service->read("let's go with the second one", [], 'direct')->choose);
    }

    public function test_a_choice_is_ignored_outside_the_direct_step(): void
    {
        [$service] = $this->service('{"in_scope":true,"spec":{},"choose":"Modern"}');

        $this->assertNull($service->read('modern', [], 'describe')->choose);
    }

    public function test_the_model_can_refuse_but_only_with_a_known_code(): void
    {
        [$service] = $this->service('{"in_scope":false,"refusal":"unsafe"}');
        $this->assertSame('unsafe', $service->read('x', [], 'describe')->refusal);

        [$service] = $this->service('{"in_scope":false,"refusal":"because I said so"}');
        $this->assertSame('off_topic', $service->read('x', [], 'describe')->refusal);

        [$service] = $this->service('{"in_scope":true,"refusal":"unsafe"}');
        $this->assertNull($service->read('x', [], 'describe')->refusal);
    }

    public function test_values_the_model_invents_never_reach_the_spec(): void
    {
        [$service] = $this->service('{"in_scope":true,"spec":{"category":"Spaceship","metal":"Gold","style":"Steampunk"},"details_add":["Laser"],"details_remove":[]}');

        $spec = StudioPack::applyPatch([], $service->read('x', [], 'describe')->patch);

        $this->assertSame(['metal' => 'Yellow gold'], $spec);
    }

    public function test_when_no_model_answers_the_keyword_table_reads_the_message(): void
    {
        [$service, $model] = $this->service(null);

        $reading = $service->read('Leaf-shaped hoops in rose gold', [], 'describe');

        $this->assertSame(1, $model->calls);
        $this->assertSame('rules', $reading->source);
        $this->assertSame(['Earrings', 'Rose gold', 'Nature-inspired'], StudioPack::tags(StudioPack::applyPatch([], $reading->patch)));
    }

    public function test_a_reply_that_is_not_json_falls_back_instead_of_failing(): void
    {
        [$service] = $this->service('Sure! Here is your ring.');

        $this->assertSame('rules', $service->read('a platinum ring', [], 'describe')->source);
    }

    public function test_the_fallback_can_still_read_a_direction_choice_but_not_feedback(): void
    {
        [$service] = $this->service(null);

        $this->assertSame('modern', $service->read("let's go with Modern", [], 'direct')->choose);
        $this->assertSame('timeless', $service->read('Timeless', [], 'direct')->choose);
        $this->assertNull($service->read('make it more modern', [], 'direct')->choose);
        $this->assertNull($service->read('thinner band, pear stone', [], 'direct')->choose);
    }
}
