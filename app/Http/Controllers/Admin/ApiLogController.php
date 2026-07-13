<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiLog;
use App\Services\Admin\ApiLogAnalyticsService;
use Illuminate\Http\Request;

class ApiLogController extends Controller
{
    public function __construct(
        private readonly ApiLogAnalyticsService $analytics,
    ) {}

    public function index()
    {
        return view('admin.pages.api_logs.index');
    }

    public function dashboard(Request $request)
    {
        try {
            return response()->json($this->analytics->buildDashboard($request));
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Unable to load dashboard. Check LOGS_DB_* settings.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function logs(Request $request)
    {
        try {
            $query = $this->analytics
                ->applyFilters(ApiLog::query(), $request)
                ->latest('requested_at');

            $paginator = $query->paginate((int) $request->get('per_page', 25));

            return response()->json([
                'data' => collect($paginator->items())->map(fn (ApiLog $log) => [
                    'id' => $log->id,
                    'request_id' => $log->request_id,
                    'request_method' => $log->request_method,
                    'request_url' => $log->request_url,
                    'status_code' => $log->status_code,
                    'processing_time_ms' => $log->processing_time_ms,
                    'db_query_count' => $log->db_query_count,
                    'authenticated' => (bool) $log->authenticated,
                    'requested_at' => ApiLog::formatTimestamp($log->requested_at),
                ]),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function show(int $apiLog)
    {
        $log = ApiLog::query()->findOrFail($apiLog);

        return response()->json($log);
    }
}
