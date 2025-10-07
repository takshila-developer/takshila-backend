<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JewelrySetting;
use Illuminate\Http\Request;

class JewelrySettingsController extends Controller
{
    public function editAll()
    {
        $settings = JewelrySetting::orderBy('category')->get();
        return view('admin.pages.settings.index', compact('settings'));
    }

    public function updateAll(Request $request)
    {
        foreach ($request->input('settings', []) as $id => $data) {
            $setting = JewelrySetting::find($id);
            if ($setting) {
                $setting->update([
                    'name' => $data['name'],
                    'sub_name' => $data['sub_name'],
                    'value' => $data['value'],
                ]);
            }
        }

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
