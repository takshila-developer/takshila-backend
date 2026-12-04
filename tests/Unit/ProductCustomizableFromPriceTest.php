<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\JewelryCalculationService;
use PHPUnit\Framework\TestCase;

class ProductCustomizableFromPriceTest extends TestCase
{
    /**
     * A calculator that records its input instead of reading jewelry_settings.
     */
    private function calculator(): JewelryCalculationService
    {
        return new class extends JewelryCalculationService
        {
            /** @var list<array<string, mixed>> */
            public array $inputs = [];

            public function __construct() {}

            public function calculatePrice(array $data): array
            {
                $this->inputs[] = $data;

                return ['success' => true, 'totalPrice' => 100.0];
            }
        };
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function product(array $meta, string $fabrication = Product::FABRICATION_CO_FABRICATED): Product
    {
        return (new Product)->forceFill([
            'fabrication_type' => $fabrication,
            'meta_data' => json_encode($meta + [
                'metalType' => 'gold',
                'goldKarat' => '14K',
                'goldType' => 'yellow',
                'stoneType' => 'sapphire',
                'quality' => 'premium',
                'totalCaratWeight' => 1,
                'ringSize' => '6.0',
                'royalties' => 5,
            ]),
        ]);
    }

    public function test_from_price_is_silver_with_a_moissanite_of_the_same_carat(): void
    {
        $calculator = $this->calculator();

        $this->assertSame(105.0, $this->product([])->customizableFromPrice($calculator));
        $input = $calculator->inputs[0];
        $this->assertSame('silver', $input['metalType']);
        $this->assertSame('none', $input['goldPlating']);
        $this->assertArrayNotHasKey('goldKarat', $input);
        $this->assertSame('moissanite', $input['stoneType']);
        $this->assertSame('good', $input['quality']);
        $this->assertSame(1.0, $input['totalCaratWeight']);
    }

    public function test_designer_locks_are_respected(): void
    {
        $calculator = $this->calculator();
        $locked = fn (array $locks) => ['share_and_earn' => ['buyer_can_change' => $locks]];

        $this->product($locked(['metal_and_colour' => false]))->customizableFromPrice($calculator);
        $this->assertSame(['gold', 'moissanite'], [$calculator->inputs[0]['metalType'], $calculator->inputs[0]['stoneType']]);

        $this->product($locked(['centre_stone' => false]))->customizableFromPrice($calculator);
        $this->assertSame(['silver', 'sapphire'], [$calculator->inputs[1]['metalType'], $calculator->inputs[1]['stoneType']]);

        $this->assertNull($this->product($locked(['metal_and_colour' => false, 'centre_stone' => false]))->customizableFromPrice($calculator));
    }

    public function test_no_from_price_when_nothing_cheaper_can_be_picked(): void
    {
        $calculator = $this->calculator();

        $platinum = ['metalType' => 'platinum', 'stoneType' => 'diamond', 'share_and_earn' => ['buyer_can_change' => ['metal_and_colour' => false]]];
        $this->assertNull($this->product($platinum)->customizableFromPrice($calculator));
        $this->assertNull($this->product([], Product::FABRICATION_PRE_FABRICATED)->customizableFromPrice($calculator));
        $this->assertSame([], $calculator->inputs);
    }
}
