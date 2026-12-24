<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Manga extends Model
{
    use HasFactory;

    /** Trạng thái truyện: giá trị lưu trong DB => nhãn hiển thị */
    public const STATUSES = [
        'ongoing' => 'Đang ra',
        'completed' => 'Hoàn thành',
        'upcoming' => 'Sắp ra mắt',
    ];

    protected $fillable = ['title','author','description','cover','file_path','status'];

    protected $attributes = ['status' => 'ongoing', 'views' => 0];

    protected $casts = ['views' => 'integer'];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function genres()
    {
        return $this->belongsToMany(Genre::class);
    }

    public function chapters()
    {
        return $this->hasMany(Chapter::class);
    }
}
