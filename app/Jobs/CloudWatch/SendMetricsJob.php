<?php

namespace App\Jobs\CloudWatch;

use App\Services\CloudWatch\CloudWatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendMetricsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /**
     * @param  array<int, array<string, mixed>>  $metricData
     */
    public function __construct(
        public readonly string $namespace,
        public readonly array $metricData,
    ) {}

    public function handle(CloudWatchService $cloudWatch): void
    {
        $client = $cloudWatch->metricsClient();

        if ($client === null || $this->metricData === []) {
            return;
        }

        $cloudWatch->safely(
            fn () => $client->putMetricData([
                'Namespace' => $this->namespace,
                'MetricData' => $this->metricData,
            ]),
            'putMetricData',
        );
    }
}
