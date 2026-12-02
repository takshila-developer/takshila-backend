<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TagController extends Controller
{
    /**
     * Find a tag by name, creating it as a platform tag when it does not exist yet.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => [
                    'bail',
                    'required',
                    'string',
                    'max:255',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        if (Str::slug($value, '') === '') {
                            $fail('The tag name must contain at least one letter or number.');
                        }
                    },
                ],
            ]);

            $tag = Tag::firstOrCreatePlatform($validated['name']);

            return response()->json([
                'success' => true,
                'message' => $tag->wasRecentlyCreated ? 'Tag created successfully.' : 'Tag already exists.',
                'data' => [
                    'tag' => [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'slug' => $tag->slug,
                        'category' => $tag->category,
                        'created' => $tag->wasRecentlyCreated,
                    ],
                ],
            ], $tag->wasRecentlyCreated ? 201 : 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Artisan tag create failed', ['error' => $e->getMessage(), 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save tag.',
            ], 500);
        }
    }
}
