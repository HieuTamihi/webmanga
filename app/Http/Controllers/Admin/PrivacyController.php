<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class PrivacyController extends Controller
{
    public function edit()
    {
        return view('admin.privacy.edit', ['privacy' => Setting::privacyText()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['privacy' => 'nullable|string|max:15000']);
        Setting::firstOrCreate([])->update(['privacy' => $data['privacy'] ?? null]);

        return redirect()->route('admin.privacy.edit')->with('success', 'Đã lưu chính sách bảo mật');
    }
}
