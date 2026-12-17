<?php

namespace Tests\Unit\Studio;

use App\Services\Design\Studio\StudioPack;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StudioPackTest extends TestCase
{
    private function specFrom(string $text): array
    {
        return StudioPack::applyPatch([], StudioPack::parseWithRules($text));
    }

    public function test_the_documented_example_reads_into_the_documented_tags(): void
    {
        $spec = $this->specFrom('An oval diamond ring in yellow gold with a hidden halo');

        $this->assertSame(['Ring', 'Oval diamond', 'Yellow gold', 'Hidden halo'], StudioPack::tags($spec));
        $this->assertFalse(StudioPack::isVague($spec));
    }

    public function test_a_brief_with_no_category_is_vague_and_asks_for_it_first(): void
    {
        $spec = $this->specFrom('A delicate gold piece to wear around my ankle');

        $this->assertTrue(StudioPack::isVague($spec));
        $this->assertSame('category', StudioPack::questions($spec)[0]['key']);
    }

    public function test_a_brief_with_a_category_and_fewer_than_two_signals_is_vague(): void
    {
        $spec = ['category' => 'Ring', 'metal' => 'Yellow gold'];

        $this->assertTrue(StudioPack::isVague($spec));
        $this->assertFalse(StudioPack::isVague($spec + ['details' => ['Halo']]));
    }

    public function test_questions_are_only_the_gaps_in_order_and_at_most_three(): void
    {
        $keys = array_column(StudioPack::questions([]), 'key');
        $this->assertSame(['category', 'style', 'stone'], $keys);

        $keys = array_column(StudioPack::questions(['category' => 'Ring', 'style' => 'Classic']), 'key');
        $this->assertSame(['stone', 'occasion'], $keys);

        $this->assertSame([], StudioPack::questions([
            'category' => 'Ring', 'style' => 'Classic', 'stone' => 'Diamond', 'occasion' => 'Birthday',
        ]));
    }

    public function test_every_question_offers_surprise_me_and_other(): void
    {
        foreach (StudioPack::questions([]) as $question) {
            $options = $question['options'];
            $this->assertSame(StudioPack::OTHER, end($options));
            $this->assertContains(StudioPack::SURPRISE, $options);
        }
    }

    public function test_the_category_question_offers_all_nine_categories(): void
    {
        $options = StudioPack::questions([])[0]['options'];

        $this->assertSame(StudioPack::CATEGORIES, array_slice($options, 0, 9));
    }

    public function test_surprise_me_and_skip_fall_back_to_ring_and_classic(): void
    {
        $spec = StudioPack::withDefaults(['metal' => 'Platinum']);

        $this->assertSame('Ring', $spec['category']);
        $this->assertSame('Classic', $spec['style']);
        $this->assertSame('Platinum', $spec['metal']);
    }

    public function test_a_later_message_only_changes_the_fields_it_mentions(): void
    {
        $spec = $this->specFrom('An oval diamond ring in yellow gold with a hidden halo');
        $next = StudioPack::applyPatch($spec, ['spec' => ['metal' => 'Platinum']]);

        $this->assertSame('Platinum', $next['metal']);
        $this->assertSame('Oval', $next['shape']);
        $this->assertSame(['Hidden halo'], $next['details']);
    }

    public function test_details_can_be_added_and_removed_and_hidden_halo_replaces_halo(): void
    {
        $spec = StudioPack::applyPatch(['category' => 'Ring'], ['details_add' => ['Halo', 'Pavé band']]);
        $this->assertSame(['Halo', 'Pavé band'], $spec['details']);

        $spec = StudioPack::applyPatch($spec, ['details_add' => ['hidden halo'], 'details_remove' => ['pave band']]);
        $this->assertSame(['Hidden halo'], $spec['details']);

        $spec = StudioPack::applyPatch($spec, ['details_remove' => ['Hidden halo']]);
        $this->assertArrayNotHasKey('details', $spec);
    }

    public function test_anything_outside_the_schema_is_dropped(): void
    {
        $clean = StudioPack::sanitizeSpec([
            'category' => 'Spaceship',
            'shape' => 'Oval',
            'stone' => 'Unobtainium',
            'metal' => '18k gold',
            'style' => 'Vintage',
            'price' => 5,
            'details' => ['Halo', 'Rocket boosters'],
            'evil' => '<script>',
        ]);

        $this->assertSame(['shape' => 'Oval', 'style' => 'Vintage', 'details' => ['Halo']], $clean);
    }

    public function test_alternative_wordings_map_to_the_packs_own_values(): void
    {
        $clean = StudioPack::sanitizeSpec([
            'category' => 'earring',
            'stone' => 'lab-grown diamond',
            'metal' => 'pink gold',
            'style' => 'modern',
            'occasion' => 'for her',
            'shape' => 'emerald',
            'details' => ['pave', 'trilogy'],
        ]);

        $this->assertSame('Earrings', $clean['category']);
        $this->assertSame('Diamond', $clean['stone']);
        $this->assertSame('Rose gold', $clean['metal']);
        $this->assertSame('Modern minimal', $clean['style']);
        $this->assertSame('Gift for her', $clean['occasion']);
        $this->assertSame('Emerald cut', $clean['shape']);
        $this->assertSame(['Pavé band', 'Three stone'], $clean['details']);
    }

    public function test_ruby_and_emerald_are_coloured_sapphire(): void
    {
        $ruby = StudioPack::sanitizeSpec(['stone' => 'Ruby']);
        $this->assertSame('Sapphire', $ruby['stone']);
        $this->assertSame('Red', $ruby['gem']);

        $spec = $this->specFrom('emerald cut emerald pendant');
        $this->assertSame('Emerald cut', $spec['shape']);
        $this->assertSame('Sapphire', $spec['stone']);
        $this->assertSame('Green', $spec['gem']);
    }

    public function test_a_gem_colour_needs_a_stone_and_resets_when_the_stone_changes(): void
    {
        $spec = StudioPack::applyPatch([], ['spec' => ['stone' => 'Sapphire', 'gem' => 'pink']]);
        $this->assertSame('Pink', $spec['gem']);
        $this->assertSame(['Pink sapphire'], array_slice(StudioPack::tags($spec), 0, 1));

        $spec = StudioPack::applyPatch($spec, ['spec' => ['stone' => 'Diamond']]);
        $this->assertArrayNotHasKey('gem', $spec);

        $this->assertArrayNotHasKey('gem', StudioPack::sanitizeSpec(['gem' => 'Pink']));
    }

    public function test_no_stone_clears_shape_and_gem(): void
    {
        $spec = StudioPack::applyPatch(['stone' => 'Sapphire', 'shape' => 'Oval', 'gem' => 'Blue'], ['spec' => ['stone' => 'No stone']]);

        $this->assertSame(['stone' => 'No stone'], $spec);
    }

    #[DataProvider('categoryBriefs')]
    public function test_the_keyword_fallback_picks_the_right_category(string $text, ?string $expected): void
    {
        $this->assertSame($expected, $this->specFrom($text)['category'] ?? null);
    }

    public static function categoryBriefs(): array
    {
        return [
            'ring' => ['a solitaire ring', 'Ring'],
            'earring is not a ring' => ['diamond earrings', 'Earrings'],
            'hoops' => ['Leaf-shaped hoops in rose gold', 'Earrings'],
            'cufflinks beat cuff' => ['gold cufflinks', 'Cufflinks'],
            'ankle chain beats chain' => ['a thin ankle chain', 'Anklet'],
            'pink is not a pin' => ['a pink sapphire', null],
            'studio is not a stud' => ['Design Studio, make something nice', null],
            'bangle' => ['a gold bangle', 'Bracelet'],
        ];
    }

    public function test_tags_follow_the_documented_composition(): void
    {
        $this->assertSame(['Earrings', 'Diamond'], StudioPack::tags(['category' => 'Earrings', 'stone' => 'Diamond']));
        $this->assertSame(['Ring', 'Oval'], StudioPack::tags(['category' => 'Ring', 'shape' => 'Oval']));
        $this->assertSame(
            ['Pendant', 'Emerald cut red sapphire', 'Rose gold plated', 'Vintage', 'Birthday'],
            StudioPack::tags([
                'category' => 'Pendant', 'shape' => 'Emerald cut', 'stone' => 'Sapphire', 'gem' => 'Red',
                'metal' => 'Rose gold plated', 'style' => 'Vintage', 'occasion' => 'Birthday',
            ]),
        );
    }

    public function test_answers_split_into_taps_and_typed_text_and_echo_in_question_order(): void
    {
        $read = StudioPack::readAnswers([
            'stone' => 'Diamond',
            'category' => 'Earrings',
            'style' => ['other' => '  steampunk  '],
            'occasion' => StudioPack::SURPRISE,
        ]);

        $this->assertSame(['category' => 'Earrings', 'stone' => 'Diamond'], $read['choices']);
        $this->assertSame(['style' => 'steampunk'], $read['other']);
        $this->assertSame(['Earrings', 'steampunk', 'Diamond'], $read['echo']);
    }

    public function test_answers_outside_the_options_are_ignored(): void
    {
        $read = StudioPack::readAnswers(['category' => 'Teapot', 'style' => 'Vintage']);

        $this->assertSame(['style' => 'Vintage'], $read['choices']);
    }

    public function test_directions_are_timeless_modern_and_signature_with_a_blurb_from_the_spec(): void
    {
        $this->assertSame(['Timeless', 'Modern', 'Signature'], array_column(StudioPack::DIRECTIONS, 'title'));

        $spec = $this->specFrom('An oval diamond ring in yellow gold with a hidden halo');
        $this->assertSame(
            'Classic proportions and quiet luxury — an oval diamond ring in yellow gold with a hidden halo.',
            StudioPack::blurb(StudioPack::DIRECTIONS[0], $spec),
        );

        $earrings = StudioPack::blurb(StudioPack::DIRECTIONS[1], ['category' => 'Earrings', 'metal' => 'Rose gold']);
        $this->assertStringContainsString('earrings in rose gold', $earrings);
        $this->assertStringNotContainsString('a earrings', $earrings);
    }

    public function test_tweaks_read_into_the_spec(): void
    {
        $spec = ['category' => 'Ring', 'style' => 'Classic', 'details' => ['Halo', 'Initial']];

        $simpler = StudioPack::applyTweak($spec, 'simpler');
        $this->assertSame('Modern minimal', $simpler['spec']['style']);
        $this->assertSame(['Initial'], $simpler['spec']['details']);

        $this->assertSame('Bold statement', StudioPack::applyTweak($spec, 'bolder')['spec']['style']);
        $this->assertSame('Vintage', StudioPack::applyTweak($spec, 'more_vintage')['spec']['style']);
        $this->assertNull(StudioPack::applyTweak($spec, 'weirder'));
    }

    public function test_names_are_three_distinct_picks_shaped_by_style_and_stone(): void
    {
        $names = StudioPack::names(['style' => 'Vintage', 'stone' => 'Sapphire'], 'K7M2N9PX');

        $this->assertCount(3, $names);
        $this->assertCount(3, array_unique($names));
        $this->assertSame($names, StudioPack::names(['style' => 'Vintage', 'stone' => 'Sapphire'], 'K7M2N9PX'));
    }

    public function test_titles_and_names_respect_their_limits(): void
    {
        $title = StudioPack::titleFromBrief('An oval diamond ring in yellow gold with a hidden halo for my wife');
        $this->assertLessThanOrEqual(StudioPack::NAME_MAX_LENGTH, mb_strlen($title));
        $this->assertSame('An oval diamond ring in yellow gold with', $title);
        $this->assertSame('Plain rose gold leaf hoops, no stones', StudioPack::titleFromBrief('Plain rose gold leaf hoops, no stones'));
        $this->assertSame('Short brief', StudioPack::titleFromBrief('Short brief'));

        $this->assertSame(StudioPack::NAME_MAX_LENGTH, mb_strlen(StudioPack::cleanName(str_repeat('a', 80))));
        $this->assertSame('Fern', StudioPack::cleanName("  <b>Fern</b>\n"));
    }

    public function test_a_version_note_is_the_persons_own_words_trimmed(): void
    {
        $this->assertSame('make the hoops a little bigger', StudioPack::noteFromInstruction("  make the hoops a little bigger. \n"));
        $this->assertLessThanOrEqual(90, mb_strlen(StudioPack::noteFromInstruction(str_repeat('word ', 60))));
    }

    public function test_materials_default_from_the_spec_to_14k_yellow_gold_and_a_diamond(): void
    {
        $default = StudioPack::materialsFromSpec([]);
        $this->assertSame('gold', $default['metalFamily']);
        $this->assertSame('yellow', $default['goldColor']);
        $this->assertSame('14K', $default['karat']);
        $this->assertSame('diamond', $default['stoneFamily']);

        $plated = StudioPack::materialsFromSpec(['metal' => 'Rose gold plated', 'stone' => 'Sapphire', 'shape' => 'Emerald cut']);
        $this->assertSame('gold-plated', $plated['metalFamily']);
        $this->assertSame('rose', $plated['goldPlating']);
        $this->assertSame('sapphire', $plated['stoneFamily']);
        $this->assertSame('Emerald', $plated['stoneShape']);

        $this->assertSame('platinum', StudioPack::materialsFromSpec(['metal' => 'Platinum'])['metalFamily']);
        $this->assertSame('none', StudioPack::materialsFromSpec(['stone' => 'No stone'])['stoneFamily']);
    }

    public function test_a_halo_turns_side_stones_on_by_default(): void
    {
        $this->assertFalse(StudioPack::materialsFromSpec([])['sideStones']);
        $this->assertTrue(StudioPack::materialsFromSpec(['details' => ['Hidden halo']])['sideStones']);
        $this->assertTrue(StudioPack::materialsFromSpec(['details' => ['Pavé band']])['sideStones']);
        $this->assertFalse(StudioPack::materialsFromSpec(['stone' => 'No stone', 'details' => ['Halo']])['sideStones']);
    }

    public function test_pearls_are_not_offered(): void
    {
        $this->assertNotContains('Pearl', StudioPack::STONES);
        $this->assertSame('not_offered', StudioPack::notOffered('A pearl necklace'));
        $this->assertSame('not_offered', StudioPack::notOffered(null, 'Pearls for my mum'));
        $this->assertNull(StudioPack::notOffered('A pear-shaped diamond ring'));
        $this->assertTrue(StudioPack::isRefusalCode('not_offered'));
        $this->assertStringContainsString('moissanite', StudioPack::refusalText('not_offered'));
    }

    public function test_materials_become_image_generation_fields(): void
    {
        $payload = StudioPack::payloadFromMaterials([
            'metalFamily' => 'gold-plated', 'goldPlating' => 'white', 'stoneFamily' => 'moissanite',
            'stoneShape' => 'Pear', 'carat' => 2, 'stoneQuality' => 'Excellent',
        ]);

        $this->assertSame('silver', $payload['metalType']);
        $this->assertSame('white', $payload['goldPlating']);
        $this->assertSame('moissanite', $payload['stoneType']);
        $this->assertSame('Pear', $payload['diamondShape']);
        $this->assertSame(2.0, $payload['centerStoneCarat']);
        $this->assertSame('excellent', $payload['quality']);
    }

    public function test_materials_from_the_client_are_cleaned_to_known_keys(): void
    {
        $clean = StudioPack::sanitizeMaterials([
            'metalFamily' => 'unobtainium', 'goldColor' => 'rose', 'stoneFamily' => 'sapphire',
            'stoneShape' => 'Pear<script>', 'carat' => '99', 'surprise' => 1,
        ]);

        $this->assertSame(['goldColor' => 'rose', 'stoneFamily' => 'sapphire', 'carat' => 10.0], $clean);
    }

    public function test_update_design_changes_only_the_stones_and_keeps_the_piece(): void
    {
        $before = ['metalFamily' => 'gold', 'goldColor' => 'yellow', 'stoneFamily' => 'diamond', 'stoneShape' => 'Round', 'stoneColourId' => 'colorless', 'carat' => 1];

        [$instruction, $note] = StudioPack::materialsEdit($before, ['stoneShape' => 'Oval', 'stoneColourId' => 'black'] + $before, 'ring');

        $this->assertStringStartsWith('Using the provided photo of the ring, change only the following:', $instruction);
        $this->assertStringContainsString('Change the centre stone and any side stones to black diamond.', $instruction);
        $this->assertStringContainsString('Recut the centre stone as an oval cut', $instruction);
        $this->assertStringContainsString('the yellow gold colour and finish', $instruction);
        $this->assertStringContainsString('the number, size and positions of the side stones', $instruction);
        $this->assertStringNotContainsString('Change all of the metal', $instruction);
        $this->assertStringNotContainsString('Create an image', $instruction);
        $this->assertSame('updated to an oval-cut black diamond', $note);
    }

    public function test_update_design_reads_the_atelier_colour_over_the_specs_gem_word(): void
    {
        $before = ['stoneFamily' => 'sapphire', 'gem' => 'Pink', 'stoneShape' => 'Pear', 'carat' => 1];

        [$instruction, $note] = StudioPack::materialsEdit($before, ['stoneColourId' => 'royal-blue', 'carat' => 2] + $before, 'earrings');

        $this->assertStringContainsString('Change the centre stone and any side stones to royal blue sapphire.', $instruction);
        $this->assertStringContainsString('Make the centre stone larger (about 2 ct)', $instruction);
        $this->assertStringNotContainsString('Recut', $instruction);
        $this->assertSame('updated to a 2 ct pear-cut royal blue sapphire', $note);
    }

    public function test_update_design_can_change_the_metal_or_remove_the_stone_alone(): void
    {
        $before = ['metalFamily' => 'gold', 'goldColor' => 'yellow', 'stoneFamily' => 'diamond', 'stoneShape' => 'Round', 'carat' => 1];

        [$instruction, $note] = StudioPack::materialsEdit($before, ['goldColor' => 'rose'] + $before);
        $this->assertStringContainsString('Change all of the metal (band, setting and prongs) to rose gold.', $instruction);
        $this->assertStringContainsString('; every stone;', $instruction);
        $this->assertSame('updated to rose gold', $note);

        [$instruction, $note] = StudioPack::materialsEdit($before, ['stoneFamily' => 'none'] + $before);
        $this->assertStringContainsString('Remove the centre stone', $instruction);
        $this->assertSame('center stone removed', $note);
    }

    public function test_side_stone_settings_survive_cleaning(): void
    {
        $clean = StudioPack::sanitizeMaterials([
            'sideStones' => 'true', 'sideStoneMatch' => false, 'sideStoneFamily' => 'sapphire',
            'sideStoneColourId' => 'pink-rose', 'sideStoneShape' => 'Baguette', 'sideStoneCarat' => '0.5',
            'sideStoneQuality' => 'Bogus',
        ]);

        $this->assertSame([
            'sideStones' => true, 'sideStoneMatch' => false, 'sideStoneFamily' => 'sapphire',
            'sideStoneShape' => 'Baguette', 'sideStoneColourId' => 'pink-rose', 'sideStoneCarat' => 0.5,
        ], $clean);
    }

    public function test_update_design_adds_changes_and_removes_side_stones(): void
    {
        $before = ['metalFamily' => 'gold', 'stoneFamily' => 'diamond', 'stoneShape' => 'Round', 'carat' => 1, 'sideStones' => false];

        [$instruction, $note] = StudioPack::materialsEdit($before, ['sideStones' => true, 'sideStoneCarat' => 0.3] + $before, 'ring');
        $this->assertStringContainsString('Add small 0.3 ct round-cut colorless diamond side stones', $instruction);
        $this->assertStringNotContainsString('the number, size and positions of the side stones', $instruction);
        $this->assertStringContainsString('the centre stone;', $instruction);
        $this->assertSame('updated to 0.3 ct round-cut colorless diamond side stones', $note);

        $with = ['sideStones' => true, 'sideStoneCarat' => 0.3] + $before;
        [$instruction, $note] = StudioPack::materialsEdit($with, [
            'sideStones' => true, 'sideStoneMatch' => false, 'sideStoneFamily' => 'sapphire',
            'sideStoneColourId' => 'royal-blue', 'sideStoneShape' => 'Baguette', 'sideStoneCarat' => 0.6,
        ] + $with, 'ring');
        $this->assertStringContainsString('Change the side stones to royal blue sapphire.', $instruction);
        $this->assertStringContainsString('Recut the side stones as a baguette cut', $instruction);
        $this->assertStringContainsString('Make the side stones larger (about 0.6 ct in total)', $instruction);

        [$instruction, $note] = StudioPack::materialsEdit($with, ['sideStones' => false] + $with, 'ring');
        $this->assertStringContainsString('Remove the side stones', $instruction);
        $this->assertSame('side stones removed', $note);
    }

    public function test_side_stones_appear_in_the_material_words(): void
    {
        $words = StudioPack::materialWords(['stoneFamily' => 'diamond', 'carat' => 1, 'sideStones' => true, 'sideStoneCarat' => 0.25]);

        $this->assertSame('0.25 ct round-cut colorless diamond side stones', $words['side']);
        $this->assertNull(StudioPack::materialWords(['stoneFamily' => 'diamond'])['side']);
    }

    public function test_refusal_codes_are_known_and_have_plain_copy(): void
    {
        $this->assertTrue(StudioPack::isRefusalCode('off_topic'));
        $this->assertTrue(StudioPack::isRefusalCode('unsafe'));
        $this->assertTrue(StudioPack::isRefusalCode('trademark'));
        $this->assertFalse(StudioPack::isRefusalCode('because'));
        $this->assertNotSame('', StudioPack::refusalText('unsafe'));
        $this->assertStringContainsString('logo', StudioPack::refusalText('trademark'));
    }

    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    public static function viewRequests(): array
    {
        return [
            'top down angle' => ['top down angle of this ring', 'top'],
            'top-down view' => ['Can you show me a top-down view?', 'top'],
            'from above' => ['Show it from above please', 'top'],
            'bird’s eye' => ['bird’s eye view', 'top'],
            'side' => ['How does it look from the side?', 'side'],
            'side profile' => ['side profile of the ring', 'side'],
            'underside' => ['show the underside', 'below'],
            'close-up' => ['close-up of the stone', 'close'],
            'three-quarter' => ['3/4 view', 'angle'],
            'another angle' => ['Show me a different angle', 'another'],
            'rotate' => ['rotate it', 'another'],
            'a change' => ['make the band thinner', null],
            'from the top with no seeing word' => ['remove the stone from the top', null],
            'side stones' => ['add side stones', null],
            'view plus a change' => ['top view in rose gold', null],
            'close up a gap' => ['close up the gap between the stones', null],
            'a version' => ['show v1 from above', null],
        ];
    }

    #[DataProvider('viewRequests')]
    public function test_a_request_for_another_view_is_told_apart_from_a_change(string $text, ?string $view): void
    {
        $this->assertSame($view, StudioPack::viewOnly($text));
    }

    public function test_the_view_is_still_found_when_the_message_asks_for_more(): void
    {
        $this->assertSame('top', StudioPack::viewAsked('top view in rose gold'));
        $this->assertSame('top', StudioPack::viewAsked('show v1 from above'));
        $this->assertNull(StudioPack::viewAsked('make the band thinner'));
    }

    public function test_a_view_edit_moves_the_camera_and_keeps_the_piece(): void
    {
        [$instruction, $note] = StudioPack::viewEdit('top', 'ring');

        $this->assertStringStartsWith('Using the provided photo of the ring, show the same ring from directly above', $instruction);
        $this->assertStringContainsString('Only the camera viewpoint changes.', $instruction);
        $this->assertStringContainsString('not a new design', $instruction);
        $this->assertStringNotContainsString('Create an image', $instruction);
        $this->assertSame('top-down view', $note);

        $this->assertSame('another angle', StudioPack::viewEdit(null, 'earrings')[1]);
    }
}
