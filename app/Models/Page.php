<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory;

    protected $fillable = [
        'chapter_id',
        'image_path',
        'page_number',
    ];

    protected static function booted(): void
    {
        // Dọn ảnh cũ trên máy chủ khi trang bị thay ảnh hoặc bị xoá
        static::updated(fn (Page $page) => $page->wasChanged('image_path') && self::deleteFile($page->getOriginal('image_path')));
        static::deleted(fn (Page $page) => self::deleteFile($page->image_path));
    }

    private static function deleteFile(string $path): void
    {
        if (!Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Địa chỉ để hiển thị: ảnh trên máy chủ chỉ lưu đường dẫn, còn lại là link đầy đủ */
    public function getUrlAttribute(): string
    {
        return Str::startsWith($this->image_path, ['http://', 'https://']) ? $this->image_path : asset('storage/' . $this->image_path);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }
}
