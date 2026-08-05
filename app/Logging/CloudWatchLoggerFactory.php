<?php

namespace App\Logging;

use App\Services\CloudWatch\LogsService;
use App\Services\CloudWatch\SensitiveDataMasker;
use Monolog\Logger;

class CloudWatchLoggerFactory
{
    /**
     * Create a custom Monolog instance that ships records to CloudWatch Logs.
     *
     * @param  array<string, mixed>  $config
     */
    public function __invoke(array $config): Logger
    {
        $handler = new CloudWatchLogHandler(
            app(LogsService::class),
            app(SensitiveDataMasker::class),
            $config['level'] ?? 'error',
        );

        return new Logger('cloudwatch', [$handler]);
    }
}
