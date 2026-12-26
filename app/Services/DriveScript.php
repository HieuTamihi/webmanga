<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Đẩy ảnh lên Google Drive qua một đoạn Apps Script do quản trị viên tự triển khai trong tài khoản của mình.
 * Không cần tạo ứng dụng OAuth nên không phải xuất bản hay xác minh ứng dụng với Google.
 */
class DriveScript
{
    public const URL_RULE = 'regex:~^https://script\.google\.com/(a/macros/[\w.-]+|macros)/s/[\w-]+/exec$~';

    public function connected(): bool
    {
        return (bool) $this->url();
    }

    /** Thử địa chỉ vừa dán, dùng được mới lưu */
    public function connect(string $url): void
    {
        $this->send($url, ['folders' => []]);
        Setting::firstOrCreate([])->forceFill(['drive_script_url' => $url, 'drive_refresh_token' => null])->save();
    }

    /** @param array<string, string> $folders xem GoogleDrive::upload */
    public function upload(UploadedFile $file, string $name, array $folders): string
    {
        $id = $this->send($this->url(), [
            'folders' => $this->folders($folders),
            'name' => $name,
            'type' => $file->getMimeType(),
            'image' => base64_encode($file->getContent()),
        ])['id'] ?? throw new RuntimeException('Apps Script không trả về ảnh vừa lưu.');

        return "https://drive.google.com/thumbnail?id={$id}&sz=w1600";
    }

    public function prepare(array $folders): void
    {
        $this->send($this->url(), ['folders' => $this->folders($folders)]);
    }

    /** Đoạn mã để dán vào script.google.com, đã điền sẵn khoá của web này */
    public function code(): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        return strtr(file_get_contents(resource_path('drive-script.js')), [
            '__KEY__' => json_encode($this->key()),
            '__ROOT__' => json_encode(Setting::first()?->site_title ?: config('app.name'), $flags),
        ]);
    }

    /** Suy ra từ APP_KEY nên không phải lưu ở đâu */
    private function key(): string
    {
        return hash_hmac('sha256', 'drive-script', config('app.key'));
    }

    private function url(): ?string
    {
        return Setting::first()?->drive_script_url;
    }

    private function folders(array $folders): array
    {
        return array_map(fn ($key, $name) => compact('key', 'name'), array_keys($folders), $folders);
    }

    private function send(string $url, array $data): array
    {
        // Apps Script trả kết quả qua một lệnh chuyển trang, Http tự đi theo
        $reply = GoogleDrive::http()->timeout(120)->asJson()->post($url, ['key' => $this->key()] + $data)->throw()->json();
        if (!is_array($reply)) {
            throw new RuntimeException('Apps Script chưa cho web gọi vào. Khi triển khai, hãy chọn "Thực thi dưới dạng: Tôi" và "Người có quyền truy cập: Bất kỳ ai".');
        }
        if (isset($reply['error'])) {
            throw new RuntimeException('Apps Script báo: ' . $reply['error']);
        }

        return $reply;
    }
}
