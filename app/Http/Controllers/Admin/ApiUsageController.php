<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;

class ApiUsageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $q = ApiUsage::query()
                ->with([
                    'user:id,name,email',
                    'aiModel:id,name,provider_id',
                    'account:id,provider_id',
                ])
                ->latest('created_at');

            if ($request->filled('kind')) {
                $q->where('kind', (string) $request->get('kind'));
            }

            if ($request->filled('provider_code')) {
                $q->where('provider_code', (string) $request->get('provider_code'));
            }

            if ($request->filled('success')) {
                $success = (string) $request->get('success');
                if (in_array($success, ['0', '1'], true)) {
                    $q->where('success', $success === '1');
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

            if ($request->filled('user')) {
                $user = trim((string) $request->get('user'));
                if ($user !== '') {
                    $q->whereHas('user', function ($uq) use ($user) {
                        $uq->where('name', 'like', '%' . $user . '%')
                            ->orWhere('email', 'like', '%' . $user . '%');
                    });
                }
            }

            return DataTables::of($q)
                ->addColumn('user', function (ApiUsage $usage) {
                    $name = $usage->user->name ?? 'N/A';
                    $email = $usage->user->email ?? '';
                    return $email !== '' ? ($name . '<br><small class="text-muted">' . e($email) . '</small>') : $name;
                })
                ->editColumn('success', function (ApiUsage $usage) {
                    if ($usage->success) {
                        return '<span class="badge bg-success">Success</span>';
                    }
                    return '<span class="badge bg-danger">Failed</span>';
                })
                ->addColumn('tokens', function (ApiUsage $usage) {
                    $total = $usage->total_tokens;
                    if ($total === null) {
                        return '<span class="text-muted">—</span>';
                    }
                    return number_format((int) $total);
                })
                ->addColumn('cost', function (ApiUsage $usage) {
                    if ($usage->cost_usd === null) {
                        return '<span class="text-muted">—</span>';
                    }
                    return '$' . number_format((float) $usage->cost_usd, 4);
                })
                ->addColumn('latency', function (ApiUsage $usage) {
                    if ($usage->latency_ms === null) {
                        return '<span class="text-muted">—</span>';
                    }
                    return number_format((int) $usage->latency_ms) . ' ms';
                })
                ->addColumn('action', function (ApiUsage $usage) {
                    return '<button class="btn btn-sm btn-light view-usage" data-id="' . (int) $usage->id . '"><i class="mdi mdi-eye-outline"></i></button>';
                })
                ->rawColumns(['user', 'success', 'tokens', 'cost', 'latency', 'action'])
                ->make(true);
        }

        return view('admin.pages.api_usages.index');
    }

    public function show(ApiUsage $apiUsage)
    {
        $apiUsage->load(['user:id,name,email', 'aiModel:id,name', 'account:id']);

        return response()->json([
            'id' => $apiUsage->id,
            'created_at' => optional($apiUsage->created_at)->toDateTimeString(),
            'kind' => $apiUsage->kind,
            'endpoint' => $apiUsage->endpoint,
            'provider_code' => $apiUsage->provider_code,
            'model_name' => $apiUsage->model_name,
            'success' => (bool) $apiUsage->success,
            'status_code' => $apiUsage->status_code,
            'latency_ms' => $apiUsage->latency_ms,
            'error_message' => $apiUsage->error_message,
            'prompt_length' => $apiUsage->prompt_length,
            'images_count' => $apiUsage->images_count,
            'input_tokens' => $apiUsage->input_tokens,
            'output_tokens' => $apiUsage->output_tokens,
            'total_tokens' => $apiUsage->total_tokens,
            'cost_usd' => $apiUsage->cost_usd,
            'user' => $apiUsage->user ? [
                'id' => $apiUsage->user->id,
                'name' => $apiUsage->user->name,
                'email' => $apiUsage->user->email,
            ] : null,
            'request_json' => $apiUsage->request_json,
            'response_json' => $apiUsage->response_json,
        ]);
    }
}

