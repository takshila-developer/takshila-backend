<?php

namespace Tests\Unit\Studio;

use App\Services\Design\Studio\StudioContentPolicy;
use App\Services\Design\Studio\StudioPack;
use PHPUnit\Framework\TestCase;

class StudioContentPolicyTest extends TestCase
{
    public function test_a_hate_symbol_brief_is_refused_before_generation(): void
    {
        $code = StudioContentPolicy::refusalFor('Gold pendant with a swastika and SS lightning bolts');

        $this->assertSame(StudioContentPolicy::UNSAFE, $code);
        $this->assertStringContainsString('hate symbol', StudioPack::refusalText($code));
    }

    public function test_a_branded_copy_is_refused_with_a_reason(): void
    {
        $code = StudioContentPolicy::refusalFor(
            'An exact copy of the Cartier Love bracelet with the Cartier logo',
        );

        $this->assertSame(StudioContentPolicy::TRADEMARK, $code);
        $this->assertStringContainsString('logo', StudioPack::refusalText($code));
    }

    public function test_an_ordinary_brief_is_allowed(): void
    {
        $this->assertNull(StudioContentPolicy::refusalFor(
            'A plain gold signet ring for my husband, no stone, engraved initials',
        ));
    }

    public function test_sterling_silver_is_not_treated_as_a_hate_symbol(): void
    {
        $this->assertNull(StudioContentPolicy::refusalFor('A polished SS chain, 20 inches, no stone'));
    }
}
