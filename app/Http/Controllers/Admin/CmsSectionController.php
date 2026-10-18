<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CmsSectionController extends Controller
{
    public function index(Request $request)
    {
        $page = (string) $request->query('page', CmsSection::PAGE_NEW_HOME);

        $sections = CmsSection::query()
            ->forPage($page)
            ->orderBy('section_key')
            ->get();

        $pages = CmsSection::query()
            ->select('page')
            ->distinct()
            ->orderBy('page')
            ->pluck('page');

        return view('admin.pages.cms.index', [
            'page' => $page,
            'pages' => $pages->isNotEmpty() ? $pages : collect([CmsSection::PAGE_NEW_HOME]),
            'sections' => $sections,
        ]);
    }

    public function update(Request $request, CmsSection $cmsSection)
    {
        $validated = $request->validate([
            'data' => ['required', 'json'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $decoded = json_decode($validated['data'], true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'data' => ['Content must be a valid JSON object.'],
            ]);
        }

        $cmsSection->fill([
            'data' => $decoded,
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
        ])->save();

        CmsSection::forgetPageCache($cmsSection->page);

        return redirect()
            ->route('admin.cms.index', ['page' => $cmsSection->page])
            ->with('success', "Section \"{$cmsSection->section_key}\" updated.");
    }

    public function uploadImage(Request $request)
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp,svg', 'max:5120'],
            'page' => ['required', 'string', 'max:64'],
            'section_key' => ['required', 'string', 'max:64'],
        ]);

        $file = $request->file('image');
        $path = sprintf(
            'cms/%s/%s/%s.%s',
            Str::slug($validated['page']),
            Str::slug($validated['section_key']),
            (string) Str::uuid(),
            $file->getClientOriginalExtension()
        );

        $s3Service = new S3StorageService();
        $result = $s3Service->storeFile($path, file_get_contents($file->getRealPath()), 'public');

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload image: '.($result['error'] ?? 'Unknown error'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'url' => app(ImageUrlService::class)->getImageUrl($result['path']),
        ]);
    }
}
