<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DriveScript;
use App\Services\GoogleDrive;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GoogleDriveController extends Controller
{
    public function connect(Request $request, GoogleDrive $drive)
    {
        abort_unless($drive->configured(), 404);
        $request->session()->put('drive_state', $state = Str::random(40));

        return redirect()->away($drive->authUrl($state));
    }

    public function callback(Request $request, GoogleDrive $drive)
    {
        $state = $request->session()->pull('drive_state');
        abort_unless($state && hash_equals($state, (string) $request->query('state')), 403);

        $settings = redirect()->route('admin.settings.edit');
        if (!$request->filled('code')) {
            return $settings->with('error', 'Bạn chưa cho phép kết nối Google Drive.');
        }
        try {
            $drive->connect($request->query('code'));
        } catch (\Throwable $e) {
            report($e);

            return $settings->with('error', GoogleDrive::explain($e));
        }

        return $settings->with('success', 'Đã kết nối Google Drive. Ảnh tải lên từ giờ sẽ được lưu vào Drive.');
    }

    public function script(Request $request, DriveScript $script)
    {
        $data = $request->validate(
            ['script_url' => ['required', 'string', 'max:500', DriveScript::URL_RULE]],
            ['script_url.regex' => 'Địa chỉ phải có dạng https://script.google.com/macros/s/.../exec']
        );
        $settings = redirect()->route('admin.settings.edit');
        try {
            $script->connect($data['script_url']);
        } catch (\Throwable $e) {
            report($e);

            return $settings->withInput()->with('error', GoogleDrive::explain($e));
        }

        return $settings->with('success', 'Đã kết nối Google Drive. Ảnh tải lên từ giờ sẽ được lưu vào Drive.');
    }

    public function disconnect(GoogleDrive $drive)
    {
        $drive->disconnect();

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Đã ngắt kết nối. Ảnh cũ trên Drive vẫn hiển thị bình thường.');
    }
}
