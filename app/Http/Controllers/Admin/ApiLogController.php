<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;

class ApiLogController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            try {
                $q = $this->filteredQuery($request)->latest('created_at');

                return DataTables::of($q)
                    ->addColumn('status', function (ApiLog $log) {
                        $code = (int) ($log->status_code ?? 0);
                        if ($code >= 200 && $code < 300) {
                            return '<span class="badge bg-success">' . $code . '</span>';
                        }
                        if ($code >= 400) {
                            return '<span class="badge bg-danger">' . $code . '</span>';
                        }

                        return '<span class="badge bg-secondary">' . ($code ?: '—') . '</span>';
                    })
                    ->addColumn('auth', function (ApiLog $log) {
                        if ($log->authenticated) {
                            return '<span class="badge bg-success">Yes</span>';
                        }

                        return '<span class="badge bg-light text-dark">No</span>';
                    })
                    ->addColumn('latency', function (ApiLog $log) {
                        if ($log->processing_time_ms === null) {
                            return '<span class="text-muted">—</span>';
                        }

                        return number_format((float) $log->processing_time_ms, 2) . ' ms';
                    })
                    ->addColumn('endpoint', function (ApiLog $log) {
                        $method = e((string) ($log->request_method ?? ''));
                        $url = e((string) ($log->request_url ?? ''));

                        return '<span class="badge bg-primary me-1">' . ($method !== '' ? $method : '—') . '</span>'
                            . '<span class="text-break">' . ($url !== '' ? $url : '—') . '</span>';
                    })
                    ->addColumn('handler', function (ApiLog $log) {
                        $controller = trim((string) ($log->controller ?? ''));
                        $action = trim((string) ($log->action ?? ''));

                        if ($controller === '' && $action === '') {
                            return '<span class="text-muted">—</span>';
                        }

                        if ($controller === '') {
                            return e($action);
                        }

                        $short = class_basename($controller);

                        return e($short) . ($action !== '' ? '<br><small class="text-muted">' . e($action) . '</small>' : '');
                    })
                    ->addColumn('action', function (ApiLog $log) {
                        return '<button class="btn btn-sm btn-light view-log" data-id="' . (int) $log->id . '"><i class="mdi mdi-eye-outline"></i></button>';
                    })
                    ->editColumn('request_time', function (ApiLog $log) {
                        return optional($log->request_time)->format('Y-m-d H:i:s') ?? '—';
                    })
                    ->rawColumns(['status', 'auth', 'latency', 'endpoint', 'handler', 'action'])
                    ->make(true);
            } catch (\Throwable $e) {
                return response()->json([
                    'draw' => (int) $request->input('draw', 0),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                    'error' => 'Unable to load API logs. Check LOGS_DB_* connection settings.',
                ]);
            }
        }

        $stats = $this->buildStats($request);

        return view('admin.pages.api_logs.index', compact('stats'));
    }

    public function show(int $apiLog)
    {
        $log = ApiLog::query()->findOrFail($apiLog);

        return response()->json([
            'id' => $log->id,
            'trace_id' => $log->trace_id,
            'event' => $log->event,
            'request_method' => $log->request_method,
            'request_url' => $log->request_url,
            'controller' => $log->controller,
            'action' => $log->action,
            'user_id' => $log->user_id,
            'authenticated' => (bool) $log->authenticated,
            'status_code' => $log->status_code,
            'processing_time_ms' => $log->processing_time_ms,
            'request_time' => optional($log->request_time)->toDateTimeString(),
            'response_time' => optional($log->response_time)->toDateTimeString(),
            'created_at' => optional($log->created_at)->toDateTimeString(),
            'payload' => $log->payload,
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $q = ApiLog::query();

        if ($request->filled('event')) {
            $q->where('event', (string) $request->get('event'));
        }

        if ($request->filled('request_method')) {
            $q->where('request_method', strtoupper((string) $request->get('request_method')));
        }

        if ($request->filled('status_code')) {
            $q->where('status_code', (int) $request->get('status_code'));
        }

        if ($request->filled('authenticated')) {
            $auth = (string) $request->get('authenticated');
            if (in_array($auth, ['0', '1'], true)) {
                $q->where('authenticated', $auth === '1');
            }
        }

        if ($request->filled('request_url')) {
            $url = trim((string) $request->get('request_url'));
            if ($url !== '') {
                $q->where('request_url', 'like', '%' . $url . '%');
            }
        }

        if ($request->filled('date_from')) {
            try {
                $from = Carbon::parse((string) $request->get('date_from'))->startOfDay();
                $q->where('created_at', '>=', $from);
            } catch (\Exception $e) {
                // ignore invalid date
            }
        }

        if ($request->filled('date_to')) {
            try {
                $to = Carbon::parse((string) $request->get('date_to'))->endOfDay();
                $q->where('created_at', '<=', $to);
            } catch (\Exception $e) {
                // ignore invalid date
            }
        }

        return $q;
    }

    private function buildStats(Request $request): array
    {
        $defaults = [
            'total' => 0,
            'avg_latency_ms' => 0,
            'success_rate' => 0,
            'authenticated_count' => 0,
            'error' => null,
        ];

        try {
            $q = $this->filteredQuery($request);

            $aggregate = (clone $q)->selectRaw('
                COUNT(*) as total,
                COALESCE(AVG(processing_time_ms), 0) as avg_latency_ms,
                COALESCE(SUM(CASE WHEN status_code >= 200 AND status_code < 300 THEN 1 ELSE 0 END), 0) as success_count,
                COALESCE(SUM(CASE WHEN authenticated = true THEN 1 ELSE 0 END), 0) as authenticated_count
            ')->first();

            $total = (int) ($aggregate->total ?? 0);
            $successCount = (int) ($aggregate->success_count ?? 0);

            return [
                'total' => $total,
                'avg_latency_ms' => round((float) ($aggregate->avg_latency_ms ?? 0), 2),
                'success_rate' => $total > 0 ? round(($successCount / $total) * 100, 1) : 0,
                'authenticated_count' => (int) ($aggregate->authenticated_count ?? 0),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            $defaults['error'] = 'Unable to connect to the logs database. Configure LOGS_DB_* in .env.';

            return $defaults;
        }
    }
}
