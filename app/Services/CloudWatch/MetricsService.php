<?php

namespace App\Services\CloudWatch;

use App\Jobs\CloudWatch\SendMetricsJob;

class MetricsService
{
    public function __construct(
        private readonly CloudWatchService $cloudWatch,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $metricData
     */
    public function send(array $metricData): void
    {
        if (! $this->cloudWatch->isConfigured() || $metricData === []) {
            return;
        }

        foreach (array_chunk($metricData, 20) as $chunk) {
            SendMetricsJob::dispatch(
                namespace: (string) config('cloudwatch.namespace'),
                metricData: $chunk,
            )->onQueue((string) config('cloudwatch.queue', 'default'));
        }
    }

    /**
     * @param  array<string, string|null>  $dimensions
     */
    public function buildDatum(string $name, float $value, string $unit, array $dimensions): array
    {
        $datum = [
            'MetricName' => $name,
            'Value' => $value,
            'Unit' => $unit,
            'Timestamp' => time(),
        ];

        $filteredDimensions = [];

        foreach ($dimensions as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $filteredDimensions[] = [
                'Name' => $key,
                'Value' => (string) $value,
            ];
        }

        if ($filteredDimensions !== []) {
            $datum['Dimensions'] = $filteredDimensions;
        }

        return $datum;
    }
}
