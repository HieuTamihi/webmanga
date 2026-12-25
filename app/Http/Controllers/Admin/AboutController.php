<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class AboutController extends Controller
{
    public function edit()
    {
        return view('admin.about.edit', ['about' => Setting::aboutText()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['about' => 'nullable|string|max:10000']);
        Setting::firstOrCreate([])->update(['about' => $data['about'] ?? null]);

        return redirect()->route('admin.about.edit')->with('success', 'Đã lưu trang giới thiệu');
    }
}
