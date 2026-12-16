<?php

namespace Tests\Unit;

use App\Services\ProductSearchService;
use PHPUnit\Framework\TestCase;

class ProductSearchServiceTest extends TestCase
{
    public function test_multi_word_query_is_split_into_words(): void
    {
        $this->assertSame(['emerald', 'ring'], (new ProductSearchService)->tokens('Emerald  Rings'));
    }

    public function test_filler_words_and_single_letters_are_dropped(): void
    {
        $this->assertSame(['ring', 'her'], (new ProductSearchService)->tokens('a ring for her'));
    }

    public function test_double_s_and_short_words_keep_their_ending(): void
    {
        $this->assertSame(['glass', 'gas'], (new ProductSearchService)->tokens('glass gas'));
    }

    public function test_query_of_only_filler_words_falls_back_to_the_phrase(): void
    {
        $this->assertSame(['the'], (new ProductSearchService)->tokens('the'));
    }
}
