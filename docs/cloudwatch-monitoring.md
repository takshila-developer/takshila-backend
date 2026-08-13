# CloudWatch Monitoring

Production observability for the Laravel API **and admin portal** (`/portal/*`) using AWS CloudWatch Logs and CloudWatch Metrics. Monitoring is split into two independent layers: structured JSON logs for request tracing, and numeric metrics for dashboards and alarms.

Admin portal requests share this stack and are tagged with `event: portal_request`. API requests use `event: api_request` (or `CLOUDWATCH_EVENT_NAME`).

The separate artisan portal app has the same CloudWatch stack under `artisan/` (log group `takshila-artisan` by default, event `artisan_portal_request`).

## Enable / disable

Set in `.env`:

```env
CLOUDWATCH_ENABLED=true
CLOUDWATCH_NAMESPACE=Laravel/API
CLOUDWATCH_LOG_GROUP=laravel-api
CLOUDWATCH_LOG_STREAM=application
CLOUDWATCH_EVENT_NAME=api_request
CLOUDWATCH_QUEUE=default
```

CloudWatch reuses existing S3 AWS credentials:

- `AWS_ACCESS_KEY_ID`
- `AWS_SECRET_ACCESS_KEY`
- `AWS_DEFAULT_REGION`

Set `CLOUDWATCH_ENABLED=false` to disable monitoring entirely. When disabled, middleware is a no-op and no AWS calls are made.

## Architecture

| Layer | Service | AWS API | Purpose |
|-------|---------|---------|---------|
| Logs | `LogsService` | CloudWatch Logs `putLogEvents` | Structured JSON per API / portal request |
| Metrics | `MetricsService` | CloudWatch `putMetricData` | Dashboards, alarms, trends |

Core classes live under `app/Services/CloudWatch/`. Request logging is built by `app/Logging/ApiRequestLogger.php`. API requests pass through `app/Http/Middleware/ApiMonitoringMiddleware.php` on the `api` stack; admin `/portal/*` routes also run that middleware.

`MonitoringContext` is request-scoped and collects DB, cache, queue, storage, and external-service counters during the request.

## Request ID correlation

Each API request is assigned a single correlation ID used in logs and response headers.

1. If the client sends `X-Request-Id`, `X-Correlation-Id`, or `Request-Id`, that value is reused (sanitized).
2. If none are present, a UUID is generated.
3. The resolved ID is returned on every response as `X-Request-Id`.
4. Structured logs include `request_id` and `request_id_source` (`incoming` or `generated`).

Configure header priority in `config/cloudwatch.php` under `request_id_headers`.

## How logs are sent

1. `ApiMonitoringMiddleware` captures request start/end times.
2. `ApiRequestLogger` builds a structured JSON payload (request, response, timing, user, DB, cache, etc.).
3. Sensitive fields are masked by `SensitiveDataMasker` before leaving the app.
4. `LogsService::send()` queues `SendLogEventJob`.
5. The job writes to CloudWatch Logs using a stream named `{log_stream}-{hostname}-{date}`.

Logs never include raw metrics. Metrics are sent separately.

### Where logs appear in CloudWatch

AWS Console → **CloudWatch** → **Logs** → **Log groups** → `laravel-api` (or your `CLOUDWATCH_LOG_GROUP`) → log streams.

Use **Logs Insights** to query JSON fields, for example:

```sql
fields @timestamp, request_id, request.method, request.url, response.status_code, response.error_message, timing.response_time_ms
| filter event = "api_request"
| sort @timestamp desc
| limit 50
```

Error responses include `response.body` (masked JSON) and `response.error_message`. Unhandled and caught exceptions include class, message, file, line, stack trace, and previous exception under `exception`.

## How metrics are sent

1. `RequestMetricsCollector` builds metric data points after each API request.
2. `MetricsService::send()` batches up to 20 data points per `putMetricData` call.
3. `SendMetricsJob` is queued on `CLOUDWATCH_QUEUE` (default: `default`).

### Metric namespace

`Laravel/API` (configurable via `CLOUDWATCH_NAMESPACE`).

### Metrics emitted

| Metric | Unit | When |
|--------|------|------|
| RequestCount | Count | Every API request |
| ResponseTime | Milliseconds | Every API request |
| ProcessingTime | Milliseconds | Every API request |
| MemoryUsage | Megabytes | Every API request |
| PeakMemoryUsage | Megabytes | Every API request |
| DatabaseQueryCount | Count | Every API request |
| DatabaseQueryTime | Milliseconds | Every API request |
| QueueJobs | Count | Every API request |
| OpenAICalls, OpenAITokensIn, OpenAITokensOut, OpenAICost | Count / None | When OpenAI calls occur |
| S3Uploads | Count | When S3 uploads are recorded |
| HTTP200, HTTP201, HTTP400, … | Count | Matching response status |
| ExceptionCount | Count | On unhandled exceptions |
| TestMetric | Count | `/cloudwatch/test` only |

### Dimensions

When applicable, metrics include:

- Endpoint
- Method
- Environment
- StatusCode
- Controller
- Action

### Where metrics appear in CloudWatch

AWS Console → **CloudWatch** → **Metrics** → **All metrics** → **Laravel/API**.

Create dashboards and alarms from these custom metrics.

## Sensitive data

These fields are never logged in plain text (replaced with `***`):

`password`, `password_confirmation`, `token`, `access_token`, `refresh_token`, `authorization`, `cookie`, `secret`, `api_key`, `credit_card`, `cvv`

Applies to request payload, query parameters, route parameters, headers, and response bodies.

## Database monitoring

`MonitoringServiceProvider` listens to `QueryExecuted` events:

- Query count
- Total query time (ms)
- Slow queries above `CLOUDWATCH_SLOW_QUERY_THRESHOLD_MS` (default 200 ms)

SQL text is normalized; bindings are not logged.

## Exception monitoring

- API exceptions are captured in middleware and included in the structured request log.
- `MonitoringExceptionReporter` handles exceptions outside the middleware flow (or when middleware has not already published).
- `ExceptionCount` is incremented without affecting the API response.

## Adding new metrics

Inject `MetricsService` or resolve `MonitoringContext` and call collector methods from your integration code.

Example — custom business metric:

```php
use App\Services\CloudWatch\MetricsService;

public function __construct(private MetricsService $metrics) {}

$this->metrics->send([
    $this->metrics->buildDatum('OrdersCreated', 1, 'Count', [
        'Endpoint' => '/api/v1/orders',
        'Method' => 'POST',
        'Environment' => app()->environment(),
        'StatusCode' => '201',
        'Controller' => 'OrderController',
        'Action' => 'store',
    ]),
]);
```

For per-request counters, extend `MonitoringContext` with a new property and increment method, then add the metric in `RequestMetricsCollector::collect()`.

## Adding new log fields

1. Add counters or data to `MonitoringContext`.
2. Populate them from your integration (event listener, service call, etc.).
3. Include the field in `ApiRequestLogger::build()` under the appropriate section (`storage`, `external_services`, etc.).

Do not add metrics to log payloads.

### Example integrations

**S3 uploads** (without changing core S3 logic):

```php
app(\App\Services\CloudWatch\MonitoringContext::class)->recordS3Upload();
```

**OpenAI calls**:

```php
app(\App\Services\CloudWatch\MonitoringContext::class)->recordOpenAiCall(
    model: 'gpt-4o',
    tokensIn: 120,
    tokensOut: 450,
    cost: 0.0123,
    durationMs: 890.5,
);
```

## Test and health endpoints

| Route | Purpose |
|-------|---------|
| `GET /cloudwatch/health` | AWS connectivity, CloudWatch status, current config |
| `GET /cloudwatch/test` | Queues `TestMetric` and a sample structured log |

Run a queue worker so queued monitoring jobs are processed:

```bash
php artisan queue:work
```

## Performance and reliability

- AWS clients are singletons via `CloudWatchService` (dependency injection).
- Log and metric writes are queued to avoid blocking responses.
- Monitoring failures are caught and swallowed; they never interrupt requests.
- Sequence tokens for CloudWatch Logs are cached per log stream.

## IAM permissions

The AWS user/role needs at minimum:

- `cloudwatch:PutMetricData`
- `cloudwatch:ListMetrics`
- `logs:CreateLogGroup`
- `logs:CreateLogStream`
- `logs:PutLogEvents`
- `logs:DescribeLogGroups`

Existing S3 permissions are unchanged.

## Files reference

```
config/cloudwatch.php
app/Services/CloudWatch/
    CloudWatchService.php
    MetricsService.php
    LogsService.php
    MonitoringContext.php
    RequestMetricsCollector.php
    SensitiveDataMasker.php
    MonitoringExceptionReporter.php
app/Http/Middleware/ApiMonitoringMiddleware.php
app/Logging/ApiRequestLogger.php
app/Providers/MonitoringServiceProvider.php
app/Jobs/CloudWatch/
    SendMetricsJob.php
    SendLogEventJob.php
```
