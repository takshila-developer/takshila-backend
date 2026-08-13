<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use App\Support\Countries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class JobPostingController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $jobs = JobPosting::query()
                ->select([
                    'id',
                    'title',
                    'slug',
                    'department',
                    'location',
                    'country',
                    'wfh',
                    'employment_type',
                    'is_published',
                    'published_at',
                    'created_at',
                ])
                ->latest('created_at');

            return DataTables::of($jobs)
                ->addColumn('is_published', function (JobPosting $job) {
                    $checked = $job->is_published ? ' checked' : '';
                    $switchId = 'job-status-' . $job->id;

                    return '
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input toggle-published" id="' . $switchId . '" data-id="' . $job->id . '"' . $checked . '>
                        <label class="custom-control-label" for="' . $switchId . '"></label>
                    </div>';
                })
                ->editColumn('title', function (JobPosting $job) {
                    return '<a href="' . route('admin.careers.jobs.show', $job->id) . '" class="text-primary fw-medium">' . e(Str::limit($job->title, 50)) . '</a>';
                })
                ->editColumn('employment_type', fn (JobPosting $job) => e($job->employmentTypeLabel()))
                ->editColumn('country', fn (JobPosting $job) => e($job->countryLabel()))
                ->editColumn('wfh', fn (JobPosting $job) => e($job->wfhLabel()))
                ->editColumn('published_at', fn (JobPosting $job) => $job->published_at ? $job->published_at->format('Y-m-d H:i') : '—')
                ->editColumn('created_at', fn (JobPosting $job) => $job->created_at ? $job->created_at->format('Y-m-d H:i') : '—')
                ->addColumn('action', function (JobPosting $job) {
                    return '
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="' . route('admin.careers.jobs.show', $job->id) . '"><i class="mdi mdi-eye-outline mr-1"></i> View</a>
                            <a class="dropdown-item" href="' . route('admin.careers.jobs.edit', $job->id) . '"><i class="mdi mdi-pencil-outline mr-1"></i> Edit</a>
                            <a class="dropdown-item delete-job text-danger" href="javascript:void(0);" data-id="' . $job->id . '"><i class="mdi mdi-delete-outline mr-1"></i> Delete</a>
                        </div>
                    </div>';
                })
                ->rawColumns(['title', 'is_published', 'action'])
                ->make(true);
        }

        return view('admin.pages.careers.jobs.index');
    }

    public function create(): View
    {
        return view('admin.pages.careers.jobs.create', array_merge(
            $this->formOptions(),
            ['job' => null, 'heroImageUrl' => null]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = $this->validator($request);

        if ($validator->fails()) {
            toastr()->error($validator->errors()->first(), ['title' => 'Validation Error!']);

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $slug = $this->uniqueSlug($request->title);
        $heroImage = $this->storeHeroImage($request);
        $isPublished = $request->input('is_published') == '1';

        $publishedAt = null;
        if ($isPublished) {
            $publishedAt = $request->published_at ?: now();
        }

        JobPosting::create([
            'title' => $request->title,
            'slug' => $slug,
            'department' => $request->department,
            'location' => $request->location,
            'country' => Countries::normalize($request->input('country', [])),
            'wfh' => $request->wfh,
            'employment_type' => $request->employment_type,
            'description' => $request->description,
            'hero_image' => $heroImage,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
            'sort_order' => (int) ($request->sort_order ?? 0),
        ]);

        toastr()->success('Job posting created successfully!');

        return redirect()->route('admin.careers.jobs.index');
    }

    public function show(int $id): View
    {
        $job = JobPosting::findOrFail($id);
        $imageUrlService = new ImageUrlService();
        $heroImageUrl = $job->hero_image ? $imageUrlService->getImageUrl($job->hero_image) : null;

        return view('admin.pages.careers.jobs.show', compact('job', 'heroImageUrl'));
    }

    public function edit(int $id): View
    {
        $job = JobPosting::findOrFail($id);
        $imageUrlService = new ImageUrlService();
        $heroImageUrl = $job->hero_image ? $imageUrlService->getImageUrl($job->hero_image) : null;

        return view('admin.pages.careers.jobs.edit', array_merge(
            $this->formOptions(),
            compact('job', 'heroImageUrl')
        ));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $job = JobPosting::findOrFail($id);
        $validator = $this->validator($request);

        if ($validator->fails()) {
            toastr()->error($validator->errors()->first(), ['title' => 'Validation Error!']);

            return redirect()->back()->withErrors($validator)->withInput();
        }

        if ($job->title !== $request->title) {
            $job->slug = $this->uniqueSlug($request->title, $id);
        }

        if ($request->hasFile('hero_image')) {
            $heroImage = $this->storeHeroImage($request);
            if ($heroImage) {
                $job->hero_image = $heroImage;
            }
        }

        $isPublished = $request->input('is_published') == '1';

        $publishedAt = $job->published_at;
        if ($isPublished) {
            if (! $job->is_published) {
                $publishedAt = $request->published_at ?: now();
            } else {
                $publishedAt = $request->published_at ?: $job->published_at;
            }
        }

        $job->fill([
            'title' => $request->title,
            'department' => $request->department,
            'location' => $request->location,
            'country' => Countries::normalize($request->input('country', [])),
            'wfh' => $request->wfh,
            'employment_type' => $request->employment_type,
            'description' => $request->description,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
            'sort_order' => (int) ($request->sort_order ?? 0),
        ]);
        $job->save();

        toastr()->success('Job posting updated successfully!');

        return redirect()->route('admin.careers.jobs.index');
    }

    public function destroy(int $id): JsonResponse
    {
        JobPosting::destroy($id);

        return response()->json(['success' => true]);
    }

    public function togglePublished(Request $request): JsonResponse
    {
        $job = JobPosting::findOrFail($request->id);
        $job->is_published = ! $job->is_published;

        if ($job->is_published && ! $job->published_at) {
            $job->published_at = now();
        }

        $job->save();

        return response()->json(['status' => $job->is_published]);
    }

    private function validator(Request $request)
    {
        return Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'department' => 'required|string|in:' . implode(',', JobPosting::DEPARTMENTS),
            'location' => 'required|string|max:255',
            'country' => 'required|array|min:1',
            'country.*' => 'required|string|in:' . implode(',', array_keys(Countries::ALL)),
            'wfh' => 'required|string|in:' . implode(',', array_keys(JobPosting::WFH_OPTIONS)),
            'employment_type' => 'required|string|in:' . implode(',', array_keys(JobPosting::EMPLOYMENT_TYPES)),
            'description' => 'required|string',
            'hero_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_published' => 'required|in:0,1',
            'published_at' => 'nullable|date',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }

    private function uniqueSlug(string $title, ?int $excludeId = null): string
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $counter = 1;

        while (JobPosting::where('slug', $slug)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function storeHeroImage(Request $request): ?string
    {
        if (! $request->hasFile('hero_image')) {
            return null;
        }

        try {
            $s3Service = new S3StorageService();
            $image = $request->file('hero_image');
            $fileName = 'careers/hero_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $result = $s3Service->storeFile($fileName, file_get_contents($image->getRealPath()), 'public');

            return $result['success'] ? $result['path'] : null;
        } catch (\Exception $e) {
            Log::error('Job posting hero image upload failed: ' . $e->getMessage());

            return null;
        }
    }

    private function formOptions(): array
    {
        $countries = Countries::ALL;
        asort($countries, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'departments' => JobPosting::DEPARTMENTS,
            'countries' => $countries,
            'wfhOptions' => JobPosting::WFH_OPTIONS,
            'employmentTypes' => JobPosting::EMPLOYMENT_TYPES,
        ];
    }
}
