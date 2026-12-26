<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        return view('admin.announcements.index', ['announcements' => Announcement::latest('id')->paginate(30)]);
    }

    public function store(Request $request)
    {
        Announcement::create($request->validate([
            'body' => 'required|string|max:300',
            'link' => ['nullable', 'max:500', 'url:http,https'],
        ]));

        return redirect()->route('admin.announcements.index')->with('success', 'Đã gửi thông báo tới người đọc');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('admin.announcements.index')->with('success', 'Đã xoá thông báo');
    }
}
