<?php

namespace App\Services\Admin;

use App\Models\ApiLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ApiLogAnalyticsService
{
    public function requestPathExpression(): string
    {
        return "CASE WHEN request_url ~ '^https?://' THEN regexp_replace(request_url, '^https?://[^/]+', '') ELSE request_url END";
    }

    public function endpointExpression(): string
    {
        return "CONCAT(request_method, ' ', ".$this->requestPathExpression().')';
    }

    private function applyEndpointFilter(Builder $query, string $input): Builder
    {
        $input = trim($input);
        if ($input === '') {
            return $query;
        }

        if (preg_match('/^(GET|POST|PUT|PATCH|DELETE|OPTIONS|HEAD)\s+(\S.+)$/i', $input, $matches)) {
            $query->whereRaw($this->endpointExpression().' = ?', [
                strtoupper($matches[1]).' '.trim($matches[2]),
            ]);

            return $query;
        }

        $path = str_starts_with($input, '/') ? $input : '/'.$input;
        $query->whereRaw($this->requestPathExpression().' ILIKE ?', [$path.'%']);

        return $query;
    }

    public function applyFilters(Builder $query, Request $request): Builder
    {
        $query->where('event', $request->filled('event') ? (string) $request->get('event') : 'api_request');

        if ($request->filled('request_method')) {
            $query->where('request_method', strtoupper((string) $request->get('request_method')));
        }

        if ($request->filled('status_code')) {
            $query->where('status_code', (int) $request->get('status_code'));
        } elseif ($request->filled('status_class')) {
            $class = strtolower((string) $request->get('status_class'));
            match ($class) {
                '4xx' => $query->whereBetween('status_code', [400, 499]),
                '5xx' => $query->whereBetween('status_code', [500, 599]),
                'errors' => $query->where('status_code', '>=', 400),
                default => null,
            };
        }

        if ($request->filled('authenticated')) {
            $auth = (string) $request->get('authenticated');
            if (in_array($auth, ['0', '1'], true)) {
                $query->where('authenticated', $auth === '1');
            }
        }

        if ($request->filled('endpoint')) {
            $this->applyEndpointFilter($query, (string) $request->get('endpoint'));
        } elseif ($request->filled('request_url')) {
            $url = trim((string) $request->get('request_url'));
            if ($url !== '') {
                $query->where('request_url', 'like', '%'.$url.'%');
            }
        }

        if ($request->filled('date_from')) {
            try {
                $query->where('requested_at', '>=', Carbon::parse((string) $request->get('date_from'))->startOfDay());
            } catch (\Exception) {
            }
        }

        if ($request->filled('date_to')) {
            try {
                $query->where('requested_at', '<=', Carbon::parse((string) $request->get('date_to'))->endOfDay());
            } catch (\Exception) {
            }
        }

        return $query;
    }

    public function buildDashboard(Request $request): array
    {
        $base = $this->applyFilters(ApiLog::query(), $request);
        $endpoint = $this->endpointExpression();
        $interval = $this->resolveInterval($request);

        return [
            'overview' => $this->overview(clone $base, $endpoint),
            'traffic' => $this->traffic(clone $base, $endpoint, $interval),
            'performance' => $this->performance(clone $base, $endpoint, $interval),
            'errors' => $this->errors(clone $base, $endpoint, $interval),
            'database' => $this->database(clone $base, $endpoint),
            'endpoint_detail' => $request->filled('endpoint')
                ? $this->endpointDetail(clone $base, $endpoint)
                : null,
        ];
    }

    private function resolveInterval(Request $request): string
    {
        $interval = strtolower((string) $request->get('interval', 'hour'));

        return in_array($interval, ['minute', 'hour', 'day'], true) ? $interval : 'hour';
    }

    private function formatChartLabel(Carbon $date, string $interval): string
    {
        $date = $date->timezone(config('app.timezone'));

        return $interval === 'day'
            ? $date->format('Y-m-d')
            : $date->format(ApiLog::TIMESTAMP_FORMAT);
    }

    private function overview(Builder $query, string $endpoint): array
    {
        $stats = $query->selectRaw('
            COUNT(*) as total_requests,
            COUNT(DISTINCT '.$endpoint.') as active_endpoints,
            ROUND(AVG(processing_time_ms)::numeric, 2) as avg_response_ms,
            percentile_cont(0.95) WITHIN GROUP (ORDER BY processing_time_ms) as p95_ms,
            SUM(CASE WHEN status_code >= 200 AND status_code < 300 THEN 1 ELSE 0 END) as success_count,
            SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as error_count
        ')->first();

        $todayQuery = ApiLog::query()->where('event', 'api_request')
            ->where('requested_at', '>=', now()->startOfDay());
        $requestsToday = (int) $todayQuery->count();

        $total = (int) ($stats->total_requests ?? 0);
        $success = (int) ($stats->success_count ?? 0);
        $errors = (int) ($stats->error_count ?? 0);

        return [
            'total_requests' => $total,
            'requests_today' => $requestsToday,
            'avg_response_ms' => round((float) ($stats->avg_response_ms ?? 0), 2),
            'p95_ms' => round((float) ($stats->p95_ms ?? 0), 2),
            'success_rate' => $total > 0 ? round(($success / $total) * 100, 1) : 0,
            'error_rate' => $total > 0 ? round(($errors / $total) * 100, 1) : 0,
            'active_endpoints' => (int) ($stats->active_endpoints ?? 0),
        ];
    }

    private function traffic(Builder $query, string $endpoint, string $interval): array
    {
        $trunc = match ($interval) {
            'minute' => "DATE_TRUNC('minute', requested_at)",
            'day' => "DATE_TRUNC('day', requested_at)",
            default => "DATE_TRUNC('hour', requested_at)",
        };

        $overTime = (clone $query)
            ->whereNotNull('requested_at')
            ->selectRaw("{$trunc} as bucket")
            ->selectRaw('COUNT(*) as count')
            ->groupBy(DB::raw($trunc))
            ->orderBy('bucket')
            ->limit(500)
            ->get()
            ->map(fn ($r) => [
                'label' => $this->formatChartLabel(Carbon::parse($r->bucket), $interval),
                'count' => (int) $r->count,
            ]);

        $topEndpoints = (clone $query)
            ->selectRaw("{$endpoint} as endpoint")
            ->selectRaw('COUNT(*) as count')
            ->groupBy(DB::raw($endpoint))
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['endpoint' => (string) $r->endpoint, 'count' => (int) $r->count]);

        $methods = (clone $query)
            ->selectRaw('request_method as method')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('request_method')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($r) => ['method' => (string) ($r->method ?: 'UNKNOWN'), 'count' => (int) $r->count]);

        $auth = (clone $query)
            ->selectRaw('authenticated')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('authenticated')
            ->get()
            ->map(fn ($r) => [
                'label' => $r->authenticated ? 'Authenticated' : 'Guest',
                'count' => (int) $r->count,
            ]);

        $hourly = (clone $query)
            ->whereNotNull('requested_at')
            ->selectRaw("DATE_TRUNC('hour', requested_at) as bucket")
            ->selectRaw('COUNT(*) as count')
            ->groupBy(DB::raw("DATE_TRUNC('hour', requested_at)"))
            ->orderByDesc('count')
            ->first();

        $totalInRange = (int) (clone $query)->count();
        $minutesInRange = max(1, (clone $query)
            ->whereNotNull('requested_at')
            ->selectRaw('EXTRACT(EPOCH FROM (MAX(requested_at) - MIN(requested_at))) / 60 as mins')
            ->value('mins') ?? 1);

        return [
            'interval' => $interval,
            'requests_over_time' => $overTime,
            'top_endpoints' => $topEndpoints,
            'method_distribution' => $methods,
            'auth_distribution' => $auth,
            'requests_per_minute' => round($totalInRange / max($minutesInRange, 1), 2),
            'peak_traffic_hour' => $hourly
                ? $this->formatChartLabel(Carbon::parse($hourly->bucket), 'hour').' ('.$hourly->count.' req)'
                : null,
        ];
    }

    private function performance(Builder $query, string $endpoint, string $interval): array
    {
        $stats = (clone $query)->selectRaw('
            ROUND(AVG(processing_time_ms)::numeric, 2) as avg_ms,
            percentile_cont(0.50) WITHIN GROUP (ORDER BY processing_time_ms) as p50_ms,
            percentile_cont(0.90) WITHIN GROUP (ORDER BY processing_time_ms) as p90_ms,
            percentile_cont(0.95) WITHIN GROUP (ORDER BY processing_time_ms) as p95_ms,
            percentile_cont(0.99) WITHIN GROUP (ORDER BY processing_time_ms) as p99_ms,
            MIN(processing_time_ms) as min_ms,
            MAX(processing_time_ms) as max_ms
        ')->first();

        $trunc = match ($interval) {
            'minute' => "DATE_TRUNC('minute', requested_at)",
            'day' => "DATE_TRUNC('day', requested_at)",
            default => "DATE_TRUNC('hour', requested_at)",
        };

        $trend = (clone $query)
            ->whereNotNull('requested_at')
            ->selectRaw("{$trunc} as bucket")
            ->selectRaw('percentile_cont(0.50) WITHIN GROUP (ORDER BY processing_time_ms) as p50_ms')
            ->selectRaw('percentile_cont(0.90) WITHIN GROUP (ORDER BY processing_time_ms) as p90_ms')
            ->selectRaw('percentile_cont(0.95) WITHIN GROUP (ORDER BY processing_time_ms) as p95_ms')
            ->selectRaw('percentile_cont(0.99) WITHIN GROUP (ORDER BY processing_time_ms) as p99_ms')
            ->groupBy(DB::raw($trunc))
            ->orderBy('bucket')
            ->limit(500)
            ->get()
            ->map(fn ($r) => [
                'label' => $this->formatChartLabel(Carbon::parse($r->bucket), $interval),
                'p50_ms' => round((float) $r->p50_ms, 2),
                'p90_ms' => round((float) $r->p90_ms, 2),
                'p95_ms' => round((float) $r->p95_ms, 2),
                'p99_ms' => round((float) $r->p99_ms, 2),
            ]);

        $histogram = (clone $query)
            ->whereNotNull('processing_time_ms')
            ->selectRaw('(FLOOR(processing_time_ms / 50) * 50) as bucket_ms')
            ->selectRaw('COUNT(*) as count')
            ->groupBy(DB::raw('(FLOOR(processing_time_ms / 50) * 50)'))
            ->orderBy('bucket_ms')
            ->limit(40)
            ->get()
            ->map(fn ($r) => [
                'label' => ((int) $r->bucket_ms).'-'.((int) $r->bucket_ms + 49).'ms',
                'count' => (int) $r->count,
            ]);

        $slowest = (clone $query)
            ->selectRaw("{$endpoint} as endpoint")
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('ROUND(AVG(processing_time_ms)::numeric, 2) as avg_ms')
            ->selectRaw('percentile_cont(0.95) WITHIN GROUP (ORDER BY processing_time_ms) as p95_ms')
            ->groupBy(DB::raw($endpoint))
            ->havingRaw('COUNT(*) >= 3')
            ->orderByDesc(DB::raw('percentile_cont(0.95) WITHIN GROUP (ORDER BY processing_time_ms)'))
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'endpoint' => (string) $r->endpoint,
                'count' => (int) $r->count,
                'avg_ms' => round((float) $r->avg_ms, 2),
                'p95_ms' => round((float) $r->p95_ms, 2),
            ]);

        return [
            'avg_ms' => round((float) ($stats->avg_ms ?? 0), 2),
            'p50_ms' => round((float) ($stats->p50_ms ?? 0), 2),
            'p90_ms' => round((float) ($stats->p90_ms ?? 0), 2),
            'p95_ms' => round((float) ($stats->p95_ms ?? 0), 2),
            'p99_ms' => round((float) ($stats->p99_ms ?? 0), 2),
            'min_ms' => round((float) ($stats->min_ms ?? 0), 2),
            'max_ms' => round((float) ($stats->max_ms ?? 0), 2),
            'trend' => $trend,
            'histogram' => $histogram,
            'slowest_endpoints' => $slowest,
        ];
    }

    private function errors(Builder $query, string $endpoint, string $interval): array
    {
        $stats = (clone $query)->selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as error_count,
            SUM(CASE WHEN status_code >= 400 AND status_code < 500 THEN 1 ELSE 0 END) as client_errors,
            SUM(CASE WHEN status_code >= 500 THEN 1 ELSE 0 END) as server_errors,
            SUM(CASE WHEN status_code >= 200 AND status_code < 300 THEN 1 ELSE 0 END) as success_count
        ')->first();

        $total = (int) ($stats->total ?? 0);
        $errors = (int) ($stats->error_count ?? 0);
        $clientErrors = (int) ($stats->client_errors ?? 0);
        $serverErrors = (int) ($stats->server_errors ?? 0);
        $success = (int) ($stats->success_count ?? 0);

        $trunc = match ($interval) {
            'minute' => "DATE_TRUNC('minute', requested_at)",
            'day' => "DATE_TRUNC('day', requested_at)",
            default => "DATE_TRUNC('hour', requested_at)",
        };

        $overTime = (clone $query)
            ->where('status_code', '>=', 400)
            ->whereNotNull('requested_at')
            ->selectRaw("{$trunc} as bucket")
            ->selectRaw('COUNT(*) as count')
            ->groupBy(DB::raw($trunc))
            ->orderBy('bucket')
            ->limit(500)
            ->get()
            ->map(fn ($r) => [
                'label' => $this->formatChartLabel(Carbon::parse($r->bucket), $interval),
                'count' => (int) $r->count,
            ]);

        $topByErrors = (clone $query)
            ->where('status_code', '>=', 400)
            ->selectRaw("{$endpoint} as endpoint")
            ->selectRaw('COUNT(*) as count')
            ->groupBy(DB::raw($endpoint))
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['endpoint' => (string) $r->endpoint, 'count' => (int) $r->count]);

        $statusCodes = (clone $query)
            ->selectRaw('status_code')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('status_code')
            ->orderByDesc('count')
            ->limit(15)
            ->get()
            ->map(fn ($r) => ['status_code' => (int) $r->status_code, 'count' => (int) $r->count]);

        $recentErrors = (clone $query)
            ->where('status_code', '>=', 400)
            ->latest('requested_at')
            ->limit(25)
            ->get([
                'id',
                'request_id',
                'request_method',
                'request_url',
                'status_code',
                'processing_time_ms',
                'requested_at',
            ])
            ->map(fn (ApiLog $log) => [
                'id' => $log->id,
                'request_id' => $log->request_id,
                'request_method' => $log->request_method,
                'request_url' => $log->request_url,
                'status_code' => (int) $log->status_code,
                'processing_time_ms' => $log->processing_time_ms,
                'requested_at' => ApiLog::formatTimestamp($log->requested_at),
            ]);

        return [
            'total_errors' => $errors,
            'client_errors' => $clientErrors,
            'server_errors' => $serverErrors,
            'success_count' => $success,
            'error_count' => $errors,
            'success_rate' => $total > 0 ? round(($success / $total) * 100, 1) : 0,
            'error_rate' => $total > 0 ? round(($errors / $total) * 100, 1) : 0,
            'errors_over_time' => $overTime,
            'top_endpoints_by_errors' => $topByErrors,
            'status_code_distribution' => $statusCodes,
            'recent_errors' => $recentErrors,
        ];
    }

    private function database(Builder $query, string $endpoint): array
    {
        $stats = (clone $query)->selectRaw('
            ROUND(AVG(db_query_count)::numeric, 2) as avg_query_count,
            ROUND(AVG(db_query_time_ms)::numeric, 2) as avg_query_time_ms
        ')->first();

        $byEndpoint = (clone $query)
            ->selectRaw("{$endpoint} as endpoint")
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('ROUND(AVG(db_query_count)::numeric, 2) as avg_queries')
            ->selectRaw('ROUND(AVG(db_query_time_ms)::numeric, 2) as avg_db_ms')
            ->groupBy(DB::raw($endpoint))
            ->havingRaw('COUNT(*) >= 3')
            ->orderByDesc(DB::raw('AVG(db_query_time_ms)'))
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'endpoint' => (string) $r->endpoint,
                'count' => (int) $r->count,
                'avg_queries' => round((float) $r->avg_queries, 2),
                'avg_db_ms' => round((float) $r->avg_db_ms, 2),
            ]);

        return [
            'avg_query_count' => round((float) ($stats->avg_query_count ?? 0), 2),
            'avg_query_time_ms' => round((float) ($stats->avg_query_time_ms ?? 0), 2),
            'slowest_endpoints' => $byEndpoint,
            'db_time_by_endpoint' => $byEndpoint->map(fn ($r) => [
                'endpoint' => $r['endpoint'],
                'value' => $r['avg_db_ms'],
            ])->values(),
            'query_count_by_endpoint' => $byEndpoint->map(fn ($r) => [
                'endpoint' => $r['endpoint'],
                'value' => $r['avg_queries'],
            ])->values(),
        ];
    }

    private function endpointDetail(Builder $query, string $endpoint): array
    {
        $row = $query->selectRaw('
            COUNT(*) as total_requests,
            ROUND(AVG(processing_time_ms)::numeric, 2) as avg_response_ms,
            percentile_cont(0.95) WITHIN GROUP (ORDER BY processing_time_ms) as p95_ms,
            SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as error_count,
            ROUND(AVG(db_query_time_ms)::numeric, 2) as avg_db_time_ms,
            ROUND(AVG(db_query_count)::numeric, 2) as avg_query_count
        ')->first();

        $total = (int) ($row->total_requests ?? 0);
        $errors = (int) ($row->error_count ?? 0);

        return [
            'total_requests' => $total,
            'avg_response_ms' => round((float) ($row->avg_response_ms ?? 0), 2),
            'p95_ms' => round((float) ($row->p95_ms ?? 0), 2),
            'error_rate' => $total > 0 ? round(($errors / $total) * 100, 1) : 0,
            'avg_db_time_ms' => round((float) ($row->avg_db_time_ms ?? 0), 2),
            'avg_query_count' => round((float) ($row->avg_query_count ?? 0), 2),
        ];
    }
}
