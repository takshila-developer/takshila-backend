<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $imagePrompt = Setting::where('key_name', Setting::KEY_IMAGE_PROMPT_TEMPLATE)->first();

        return view('admin.pages.settings.prompt', compact('imagePrompt'));
    }

    public function updatePrompt(Request $request)
    {
        $request->validate([
            'image_prompt_template' => 'required|string',
        ]);

        Setting::set(
            Setting::KEY_IMAGE_PROMPT_TEMPLATE,
            $request->input('image_prompt_template'),
            'text',
            Setting::GROUP_IMAGE_GENERATION
        );

        return redirect()->route('admin.settings.prompt')->with('success', 'Image prompt template updated successfully.');
    }
}
