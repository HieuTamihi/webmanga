<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Manga;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Lưu ảnh tải lên: vào Google Drive nếu đã kết nối, chưa thì vào ổ đĩa của máy chủ.
 */
class ImageStore
{
    /** Loại ảnh và dung lượng tối đa (KB) được nhận */
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:20480'];

    public function __construct(private GoogleDrive $drive, private DriveScript $script)
    {
    }

    public function toDrive(): bool
    {
        return $this->script->connected() || $this->drive->connected();
    }

    public function cover(UploadedFile $file, Manga $manga): string
    {
        return $this->store($file, 'cover', $this->folders($manga));
    }

    public function page(UploadedFile $file, Chapter $chapter, int $number): string
    {
        return $this->store($file, sprintf('%03d', $number), $this->folders($chapter->manga, $chapter));
    }

    /** Tạo sẵn thư mục của chương, để các ảnh gửi lên cùng lúc không tạo trùng thư mục */
    public function prepare(Chapter $chapter): void
    {
        if ($this->script->connected()) {
            $this->script->prepare($this->folders($chapter->manga, $chapter));
        } elseif ($this->drive->connected()) {
            $this->drive->folder($this->folders($chapter->manga, $chapter));
        }
    }

    private function store(UploadedFile $file, string $name, array $folders): string
    {
        if ($this->script->connected()) {
            return $this->script->upload($file, $name . '.' . $file->extension(), $folders);
        }
        if ($this->drive->connected()) {
            return $this->drive->upload($file, $name . '.' . $file->extension(), $folders);
        }

        // Thêm chuỗi ngẫu nhiên để trình duyệt không hiện ảnh cũ sau khi thay ảnh
        return $file->storeAs(
            implode('/', array_keys($folders)),
            $name . '-' . Str::lower(Str::random(8)) . '.' . $file->extension(),
            'public'
        );
    }

    private function folders(Manga $manga, ?Chapter $chapter = null): array
    {
        return ["manga-{$manga->id}" => $manga->title]
            + ($chapter ? ["chapter-{$chapter->id}" => "Chương {$chapter->number}"] : []);
    }
}
