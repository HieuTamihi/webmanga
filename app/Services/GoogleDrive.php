<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Đẩy ảnh lên Google Drive của quản trị viên.
 *
 * Chỉ xin quyền drive.file: web chỉ thấy các file do chính nó tạo, không đọc được phần còn lại trong Drive.
 */
class GoogleDrive
{
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';
    private const FILES = 'https://www.googleapis.com/drive/v3/files';
    private const TOKEN = 'https://oauth2.googleapis.com/token';

    /** Đã khai báo Client ID / Secret trong .env chưa */
    public function configured(): bool
    {
        return config('services.google_drive.client_id') && config('services.google_drive.client_secret');
    }

    public function connected(): bool
    {
        return $this->configured() && $this->refreshToken();
    }

    public function authUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('services.google_drive.client_id'),
            'redirect_uri' => route('admin.drive.callback'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    /** Đổi mã Google trả về lấy refresh token, rồi thử tạo thư mục gốc để chắc là dùng được */
    public function connect(string $code): void
    {
        $token = $this->requestToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => route('admin.drive.callback'),
        ]);
        if (empty($token['refresh_token'])) {
            throw new RuntimeException('Google không trả về quyền truy cập lâu dài. Hãy thử kết nối lại.');
        }
        if (!str_contains($token['scope'] ?? '', self::SCOPE)) {
            throw new RuntimeException('Bạn chưa tích cho phép lưu file vào Drive. Hãy kết nối lại và tích vào ô đó.');
        }

        $setting = Setting::firstOrCreate([]);
        $previous = $setting->drive_refresh_token;
        $setting->forceFill(['drive_refresh_token' => $token['refresh_token']])->save();
        try {
            $this->rootFolder();
            $setting->forceFill(['drive_script_url' => null])->save();
        } catch (\Throwable $e) {
            $setting->forceFill(['drive_refresh_token' => $previous])->save();
            throw $e;
        }
    }

    public function disconnect(): void
    {
        Setting::first()?->forceFill(['drive_refresh_token' => null, 'drive_script_url' => null])->save();
    }

    /**
     * Tải một ảnh lên và trả về link xem trực tiếp.
     *
     * @param array<string, string> $folders các thư mục lồng nhau, từ ngoài vào trong: mã cố định => tên hiển thị
     */
    public function upload(UploadedFile $file, string $name, array $folders): string
    {
        try {
            $id = $this->createFile($file, $name, $this->folder($folders));
        } catch (RequestException $e) {
            if ($e->response->status() !== 404) {
                throw $e;
            }
            // Thư mục đã nhớ vừa bị xoá trên Drive: tìm hoặc tạo lại rồi thử thêm một lần
            Cache::forget($this->cacheKey('root'));
            foreach (array_keys($folders) as $key) {
                Cache::forget($this->cacheKey($key));
            }
            $id = $this->createFile($file, $name, $this->folder($folders));
        }

        return "https://drive.google.com/thumbnail?id={$id}&sz=w1600";
    }

    /** Tìm hoặc tạo chuỗi thư mục, trả về ID của thư mục trong cùng */
    public function folder(array $folders): string
    {
        $parent = $this->rootFolder();
        foreach ($folders as $key => $name) {
            $parent = Cache::remember(
                $this->cacheKey($key),
                now()->addHour(),
                fn () => $this->findOrCreateFolder($key, $name, $parent)
            );
        }

        return $parent;
    }

    /** Câu báo lỗi dễ hiểu cho người dùng */
    public static function explain(\Throwable $e): string
    {
        if ($e instanceof ConnectionException) {
            return 'Không kết nối được tới Google: ' . $e->getMessage();
        }
        if ($e instanceof RequestException) {
            if ($e->response->json('error') === 'invalid_grant') {
                return 'Kết nối Google Drive đã hết hạn. Hãy vào Cài đặt và kết nối lại.';
            }
            $message = $e->response->json('error.message') ?? $e->response->json('error_description') ?? 'lỗi ' . $e->response->status();

            return 'Google Drive báo: ' . $message;
        }

        return $e->getMessage();
    }

    /** Thư mục gốc mở quyền xem cho ai có link; mọi ảnh bên trong thừa hưởng quyền này */
    private function rootFolder(): string
    {
        return Cache::remember($this->cacheKey('root'), now()->addHour(), function () {
            $id = $this->findOrCreateFolder('root', Setting::first()?->site_title ?: config('app.name'));
            $this->api()->post(self::FILES . "/{$id}/permissions", ['role' => 'reader', 'type' => 'anyone']);

            return $id;
        });
    }

    private function findOrCreateFolder(string $key, string $name, ?string $parent = null): string
    {
        $found = $this->api()->get(self::FILES, [
            'q' => "appProperties has { key='webmanga' and value='{$key}' } and trashed = false"
                . ($parent ? " and '{$parent}' in parents" : ''),
            'fields' => 'files(id)',
            'pageSize' => 1,
        ])->json('files.0.id');

        return $found ?? $this->api()->post(self::FILES . '?fields=id', array_filter([
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
            'appProperties' => ['webmanga' => $key],
            'parents' => $parent ? [$parent] : null,
        ]))->json('id');
    }

    private function createFile(UploadedFile $file, string $name, string $folder): string
    {
        $boundary = Str::random(32);
        $body = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n"
            . json_encode(['name' => $name, 'parents' => [$folder]])
            . "\r\n--{$boundary}\r\nContent-Type: {$file->getMimeType()}\r\n\r\n"
            . $file->getContent()
            . "\r\n--{$boundary}--";

        return $this->api()
            ->withBody($body, "multipart/related; boundary={$boundary}")
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id')
            ->json('id');
    }

    private function api(): PendingRequest
    {
        return $this->http()->withToken($this->accessToken())
            ->timeout(90)
            ->retry(3, 1000, fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && (
                    in_array($e->response->status(), [429, 500, 502, 503, 504])
                    || str_contains($e->response->body(), 'ateLimitExceeded')
                )))
            ->throw();
    }

    public static function http(): PendingRequest
    {
        // XAMPP trên Windows thường thiếu bộ chứng chỉ SSL, nên dùng kho chứng chỉ của Windows
        return Http::withOptions(PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')
            ? ['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]
            : []);
    }

    private function accessToken(): string
    {
        return Cache::remember($this->cacheKey('token'), now()->addMinutes(50), fn () => $this->requestToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->refreshToken(),
        ])['access_token']);
    }

    private function requestToken(array $data): array
    {
        return $this->http()->asForm()->timeout(30)->post(self::TOKEN, $data + [
            'client_id' => config('services.google_drive.client_id'),
            'client_secret' => config('services.google_drive.client_secret'),
        ])->throw()->json();
    }

    private function refreshToken(): ?string
    {
        return Setting::first()?->drive_refresh_token;
    }

    /** Gắn với tài khoản đang kết nối, để đổi tài khoản Google thì không dùng nhầm thư mục cũ */
    private function cacheKey(string $key): string
    {
        return 'drive.' . md5((string) $this->refreshToken()) . '.' . $key;
    }
}
