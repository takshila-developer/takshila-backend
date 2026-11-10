<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use Illuminate\Http\JsonResponse;

class CmsController extends Controller
{
    /** Public, cached content for a page: GET /api/v1/cms/{page} */
    public function show(string $page): JsonResponse
    {
        return response()->json([
            'success' => true,
            'page' => $page,
            'sections' => CmsSection::renderedForPage($page),
        ]);
    }
}
