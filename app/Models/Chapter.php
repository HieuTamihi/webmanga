<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    use HasFactory;

    protected $fillable = [
        'manga_id',
        'title',
        'number',
        'content',
    ];

    /** Chương đăng trong 3 ngày gần đây */
    public function getIsNewAttribute(): bool
    {
        return (bool) $this->created_at?->gte(now()->subDays(3));
    }

    public function manga()
    {
        return $this->belongsTo(Manga::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function pages()
    {
        return $this->hasMany(Page::class);
    }
}
