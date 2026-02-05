<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Tag;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    /**
     * Search tags with autocomplete
     * Returns tags matching the search query
     */
    public function search(Request $request)
    {
        $query = $request->input('q', '');
        
        if (empty($query)) {
            // Return all active tags if no query
            $tags = Tag::where('is_active', true)
                ->orderBy('name')
                ->limit(50)
                ->get();
        } else {
            // Search tags by name
            $tags = Tag::where('is_active', true)
                ->where('name', 'LIKE', '%' . $query . '%')
                ->orderBy('name')
                ->limit(50)
                ->get();
        }

        $data = $tags->map(function ($tag) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'category' => $tag->category,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data->values(),
            'count' => $data->count()
        ]);
    }

    /**
     * Create a new tag if it doesn't exist
     * Returns the tag (existing or newly created)
     */
    public function createOrGet(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Tag name is required',
            'name.string' => 'Tag name must be a string',
            'name.max' => 'Tag name cannot exceed 255 characters',
        ]);

        $name = trim($request->input('name'));
        $category = $request->input('category');

        // Generate slug from name
        $slug = Str::slug($name);
        
        // Check if tag already exists (by slug)
        $tag = Tag::where('slug', $slug)->first();

        if (!$tag) {
            // Create new tag
            $tag = Tag::create([
                'name' => $name,
                'slug' => $slug,
                'category' => $category,
                'is_active' => true,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'category' => $tag->category,
            ],
            'message' => $tag->wasRecentlyCreated ? 'Tag created successfully' : 'Tag already exists'
        ]);
    }
}
