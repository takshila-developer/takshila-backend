<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JewelrySetting;
use App\Services\JewelryCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class JewelrySettingsController extends Controller
{
    public function editAll()
    {
        return view('admin.pages.settings.index', $this->pageData());
    }

    public function calculator()
    {
        return view('admin.pages.settings.calculator', $this->pageData());
    }

    public function updateAll(Request $request)
    {
        $request->validate([
            'settings' => ['array'],
            'settings.*.value' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($request->input('settings', []) as $id => $data) {
            JewelrySetting::query()->whereKey($id)->update([
                'value' => $data['value'],
            ]);
        }

        return redirect()->back()->with('success', 'Pricing settings updated.');
    }

    public function calculate(Request $request, JewelryCalculationService $calc)
    {
        $validated = $request->validate([
            'useRingSize' => ['required', 'boolean'],
            'ringSize' => ['required_if:useRingSize,1,true', 'nullable', 'numeric', 'min:3', 'max:13.5'],
            'weight' => ['required_if:useRingSize,0,false', 'nullable', 'numeric', 'min:0'],
            'metalType' => ['required', 'in:gold,silver,platinum'],
            'stoneType' => ['required', 'in:diamond,moissanite,sapphire'],
            'goldKarat' => ['required_if:metalType,gold', 'nullable', 'in:10K,14K,18K'],
            'goldType' => ['required_if:metalType,gold', 'nullable', 'in:rose,yellow,white'],
            'goldPlating' => ['nullable', 'in:none,yellow,white,rose'],
            'quality' => ['required_if:stoneType,diamond,sapphire', 'nullable', 'in:good,premium,excellent'],
            'centerStoneCarat' => ['nullable', 'numeric', 'min:0'],
            'sideStoneCarat' => ['nullable', 'numeric', 'min:0'],
            'totalCaratWeight' => ['nullable', 'numeric', 'min:0'],
            'royalties' => ['nullable', 'numeric', 'min:0'],
        ]);

        $center = (float) ($validated['centerStoneCarat'] ?? 0);
        $side = (float) ($validated['sideStoneCarat'] ?? 0);
        $hasSplitCarat = $request->filled('centerStoneCarat') || $request->filled('sideStoneCarat');
        $totalCaratWeight = $hasSplitCarat
            ? $center + $side
            : (float) ($validated['totalCaratWeight'] ?? 0);

        $payload = [
            'metalType' => $validated['metalType'],
            'stoneType' => $validated['stoneType'],
            'totalCaratWeight' => $totalCaratWeight,
            'quality' => $validated['quality'] ?? 'good',
        ];

        if ($request->boolean('useRingSize')) {
            $payload['ringSize'] = number_format((float) $validated['ringSize'], 1, '.', '');
        } else {
            $payload['weight'] = (float) ($validated['weight'] ?? 0);
        }

        if ($validated['metalType'] === 'gold') {
            $payload['goldKarat'] = $validated['goldKarat'];
            $payload['goldType'] = $validated['goldType'];
        }

        if ($validated['metalType'] === 'silver') {
            $payload['goldPlating'] = $validated['goldPlating'] ?? 'none';
        }

        if ($validated['metalType'] === 'platinum') {
            $payload['stoneType'] = 'diamond';
            $payload['quality'] = $validated['quality'] ?? 'good';
        }

        $result = $calc->calculatePrice($payload);

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? 'Calculation failed',
            ], 500);
        }

        $royalties = (float) ($validated['royalties'] ?? 0);

        return response()->json([
            'success' => true,
            'data' => [
                'goldWeight' => $result['goldWeight'],
                'qualityCost' => $result['qualityCost'],
                'metalCost' => $result['metalCost'],
                'rodiumCost' => $result['rodiumCost'],
                'workingChargesCost' => $result['workingChargesCost'],
                'diamondSettingCost' => $result['diamondSettingCost'],
                'baseSubtotal' => $result['baseSubtotal'],
                'markupAmount' => $result['markupAmount'],
                'baseTotalPrice' => $result['baseTotalPrice'],
                'commission' => $result['commission'],
                'certificationCost' => $result['certificationCost'],
                'shipmentCost' => $result['shipmentCost'],
                'platformFee' => round((float) $result['markupAmount'], 2),
                'royalties' => round($royalties, 2),
                'totalPrice' => $result['totalPrice'],
                'customerPrice' => round((float) $result['totalPrice'] + $royalties, 2),
            ],
        ]);
    }

    /**
     * @return array<string, array<string, array<string, JewelrySetting>>>
     */
    private function indexSettings(Collection $settings): array
    {
        $index = [];

        foreach ($settings as $setting) {
            $index[$setting->category][$setting->name][$setting->sub_name ?? ''] = $setting;
        }

        return $index;
    }

    private function pick(array $index, string $category, string $name, string $subName = ''): ?JewelrySetting
    {
        return $index[$category][$name][$subName] ?? null;
    }

    private function field(
        array $index,
        string $category,
        string $name,
        string $label,
        string $unit,
        string $help = '',
        string $subName = ''
    ): ?array {
        $setting = $this->pick($index, $category, $name, $subName);
        if (! $setting) {
            return null;
        }

        return [
            'id' => $setting->id,
            'label' => $label,
            'unit' => $unit,
            'help' => $help,
            'value' => $setting->value,
        ];
    }

    /**
     * @return list<array{title: string, description: string, fields: list<array>}>
     */
    private function sections(array $index): array
    {
        $sections = [
            [
                'group' => 'rates',
                'title' => 'Rates',
                'description' => 'Used for every product category.',
                'fields' => [
                    $this->field($index, 'pricing', 'markup', 'Platform markup', '%', 'Added to piece cost. This is the platform fee.'),
                    $this->field($index, 'pricing', 'commission', 'Designer commission', '%', 'Taken from piece cost only. Not applied to platform markup, certification, shipment, or royalties.'),
                ],
            ],
            [
                'group' => 'metals',
                'title' => 'Gold',
                'description' => 'Used when the metal is gold.',
                'fields' => [
                    $this->field($index, 'cost', 'metal', 'Metal rate', '$/g', 'Gold cost = piece weight × purity × this rate.'),
                    $this->field($index, 'cost', 'workingCharges', 'Working charges', '$/g', 'Labor on the full piece weight.'),
                    $this->field($index, 'cost', 'rodium', 'Rhodium plating', '$', 'Fixed plating cost.'),
                ],
            ],
            [
                'group' => 'metals',
                'title' => 'Platinum',
                'description' => 'Used when the metal is platinum. Diamond only. Rhodium, setting, certification, and shipment match gold/diamond rates.',
                'fields' => [
                    $this->field($index, 'cost', 'metalPlatinum', 'Metal rate', '$/g', 'Platinum cost = piece weight × this rate.'),
                    $this->field($index, 'cost', 'workingChargesPlatinum', 'Working charges', '$/g', 'Labor on the full piece weight.'),
                ],
            ],
            [
                'group' => 'metals',
                'title' => 'Silver',
                'description' => 'Used when the metal is silver. No purity multiplier. Optional gold plating (yellow / white / rose) adds the plating rate into working charges.',
                'fields' => [
                    $this->field($index, 'cost', 'metalSilver', 'Metal rate', '$/g', 'Silver cost = piece weight × this rate.'),
                    $this->field($index, 'cost', 'workingChargesSilver', 'Working charges', '$/g', 'Labor on the full piece weight.'),
                    $this->field($index, 'cost', 'goldPlating', 'Gold plating', '$/g', 'Added into working charges when a gold plating color is selected. Not used for “No plating”.'),
                    $this->field($index, 'cost', 'rodiumSilver', 'Rhodium plating', '$', 'Fixed plating cost.'),
                ],
            ],
            [
                'group' => 'stones',
                'title' => 'Diamond',
                'description' => 'Stone cost = carat weight × the selected quality rate.',
                'fields' => [
                    $this->field($index, 'quality', 'good', 'Good', '$/ct'),
                    $this->field($index, 'quality', 'premium', 'Premium', '$/ct'),
                    $this->field($index, 'quality', 'excellent', 'Excellent', '$/ct'),
                    $this->field($index, 'cost', 'diamondSetting', 'Setting', '$', 'Fixed setting cost.'),
                    $this->field($index, 'cost', 'certification', 'Certification', '$', 'Added after markup. Not marked up.'),
                    $this->field($index, 'cost', 'shipmentInsurance', 'Shipment & insurance', '$', 'Added after markup. Not marked up.'),
                ],
            ],
            [
                'group' => 'stones',
                'title' => 'Moissanite',
                'description' => 'Stone cost = carat weight × the moissanite rate.',
                'fields' => [
                    $this->field($index, 'cost', 'moissanite', 'Stone rate', '$/ct'),
                    $this->field($index, 'cost', 'stoneSettingMoissanite', 'Setting', '$', 'Fixed setting cost.'),
                    $this->field($index, 'cost', 'certificationMoissanite', 'Certification', '$', 'Added after markup. Not marked up.'),
                    $this->field($index, 'cost', 'shipmentSilverMoissanite', 'Shipment & insurance', '$', 'Added after markup. Not marked up.'),
                ],
            ],
        ];

        return array_values(array_filter(array_map(function (array $section) {
            $section['fields'] = array_values(array_filter($section['fields']));

            return $section['fields'] ? $section : null;
        }, $sections)));
    }

    /**
     * @return list<array{karat: string, colors: list<array>}>
     */
    private function purityRows(array $index): array
    {
        $purity = $index['purity'] ?? [];
        $rows = [];

        foreach ($purity as $karat => $colors) {
            $colorFields = [];
            foreach ($colors as $color => $setting) {
                $colorFields[] = [
                    'id' => $setting->id,
                    'label' => ucfirst($color ?: 'default'),
                    'value' => $setting->value,
                ];
            }
            $rows[] = [
                'karat' => $karat,
                'colors' => $colorFields,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{id: int, size: string, value: mixed}>
     */
    private function sizeWeights(array $index): array
    {
        $sizes = $index['ring_size'] ?? [];
        $rows = [];

        foreach ($sizes as $size => $subs) {
            $setting = $subs[''] ?? reset($subs);
            if (! $setting) {
                continue;
            }
            $rows[] = [
                'id' => $setting->id,
                'size' => $size,
                'value' => $setting->value,
                'sort' => (float) $size,
            ];
        }

        usort($rows, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function pageData(): array
    {
        $settings = JewelrySetting::query()->get();
        $index = $this->indexSettings($settings);
        $markup = $this->pick($index, 'pricing', 'markup');
        $commission = $this->pick($index, 'pricing', 'commission');

        return [
            'markupPercent' => (float) ($markup?->value ?? 10),
            'commissionPercent' => (float) ($commission?->value ?? 3.5),
            'sections' => $this->sections($index),
            'purityRows' => $this->purityRows($index),
            'sizeWeights' => $this->sizeWeights($index),
        ];
    }
}
