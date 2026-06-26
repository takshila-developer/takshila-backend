<?php

namespace App\Services\Order;

use App\Models\OrderStage;

class OrderStageMetadata
{
    /**
     * @return array<string, mixed>
     */
    public static function forRecord(OrderStage $record, OrderTrackingPipeline $pipeline): array
    {
        if ($record->isCustomProduction()) {
            return [
                'key' => $record->stage,
                'label' => $record->label ?? 'Production Step',
                'order' => $record->sort_order ?? 350,
                'view' => 'custom_production',
                'submission_types' => [$record->submissionType()],
                'requires_customer_approval' => false,
                'stage_type' => OrderStage::TYPE_CUSTOM_PRODUCTION,
            ];
        }

        $systemKey = $record->systemKey();
        $def = $pipeline->systemStage($systemKey);

        if ($def) {
            return array_merge($def, [
                'key' => $record->stage,
                'label' => $record->label ?? $def['label'],
                'order' => $record->sort_order ?? $def['order'],
            ]);
        }

        return [
            'key' => $record->stage,
            'label' => $record->label ?? ucfirst(str_replace('_', ' ', $record->stage)),
            'order' => $record->sort_order ?? 999,
            'view' => $record->stage,
            'submission_types' => [$record->submissionType()],
            'requires_customer_approval' => false,
        ];
    }
}
