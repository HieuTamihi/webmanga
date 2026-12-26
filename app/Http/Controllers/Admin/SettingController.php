<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit()
    {
        $setting = \App\Models\Setting::first();
        $drive = app(\App\Services\GoogleDrive::class);
        $script = app(\App\Services\DriveScript::class);
        return view('admin.settings.edit', compact('setting', 'drive', 'script'));
    }

    public function update(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'site_title' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:2048',
        ]);

        $setting = \App\Models\Setting::firstOrCreate([]);

        $oldLogo = $setting->logo;

        // Chọn logo mới thì logo mới được ưu tiên hơn ô xoá
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $data['logo'] = null;
        } else {
            unset($data['logo']);
        }

        $setting->update($data);
        if ($oldLogo && $setting->logo !== $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }
        return redirect()->route('admin.settings.edit')->with('success', 'Đã lưu cài đặt');
    }
}
