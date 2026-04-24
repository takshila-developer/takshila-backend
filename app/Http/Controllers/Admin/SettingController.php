<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductType;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $imagePrompt = Setting::where('key_name', Setting::KEY_IMAGE_PROMPT_TEMPLATE)->first();
        $productTypes = ProductType::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $typePromptsBySlug = [];
        foreach ($productTypes as $type) {
            $fromSettings = Setting::get(Setting::imagePromptKeyForSlug($type->slug));
            $legacy = is_string($type->image_prompt_template) ? trim($type->image_prompt_template) : '';
            $typePromptsBySlug[$type->slug] = $fromSettings ?? ($legacy !== '' ? $type->image_prompt_template : null);
        }

        return view('admin.pages.settings.prompt', compact('imagePrompt', 'productTypes', 'typePromptsBySlug'));
    }

    public function updatePrompt(Request $request)
    {
        $request->validate([
            'image_prompt_template' => 'required|string',
            'type_prompts' => 'nullable|array',
            'type_prompts.*' => 'nullable|string',
        ]);

        Setting::set(
            Setting::KEY_IMAGE_PROMPT_TEMPLATE,
            $request->input('image_prompt_template'),
            'text',
            Setting::GROUP_IMAGE_GENERATION
        );

        $submitted = $request->input('type_prompts', []);
        foreach (ProductType::query()->orderBy('sort_order')->orderBy('name')->get() as $type) {
            $raw = $submitted[$type->slug] ?? $submitted[(string) $type->slug] ?? null;
            if ($raw === null) {
                continue;
            }
            $key = Setting::imagePromptKeyForSlug($type->slug);
            $trimmed = trim((string) $raw);
            if ($trimmed === '') {
                Setting::forget($key);
            } else {
                Setting::set($key, (string) $raw, 'text', Setting::GROUP_IMAGE_GENERATION);
            }
        }

        return redirect()->route('admin.settings.prompt')->with('success', 'Prompt templates updated successfully.');
    }
}
