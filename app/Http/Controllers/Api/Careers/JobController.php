<?php

namespace App\Http\Controllers\Api\Careers;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class JobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = JobPosting::query()
                ->published()
                ->orderBy('sort_order')
                ->orderByDesc('published_at');

            if ($request->filled('search')) {
                $term = '%' . $request->input('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', $term)
                        ->orWhere('location', 'like', $term)
                        ->orWhere('department', 'like', $term);
                });
            }

            if ($request->filled('department')) {
                $department = $request->input('department');
                $query->where(function ($q) use ($department) {
                    $q->where('department', $department)
                        ->orWhereRaw('LOWER(REPLACE(department, " ", "-")) = ?', [Str::slug($department)]);
                });
            }

            if ($request->filled('country')) {
                $query->forCountry($request->input('country'));
            }

            if ($request->filled('employment_type')) {
                $query->where('employment_type', $request->input('employment_type'));
            }

            $perPage = min(100, max(1, (int) $request->input('per_page', 50)));
            $jobs = $query->paginate($perPage);

            $data = $jobs->getCollection()->map(fn (JobPosting $job) => $job->forApi());

            return response()->json([
                'success' => true,
                'data' => [
                    'jobs' => $data,
                    'pagination' => [
                        'current_page' => $jobs->currentPage(),
                        'last_page' => $jobs->lastPage(),
                        'per_page' => $jobs->perPage(),
                        'total' => $jobs->total(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Careers jobs index API error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch jobs',
            ], 500);
        }
    }

    public function show(string $slug): JsonResponse
    {
        try {
            $job = JobPosting::query()
                ->published()
                ->where('slug', $slug)
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'job' => $job->forApi(true),
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => 'Job not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Careers job show API error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch job',
            ], 500);
        }
    }
}
