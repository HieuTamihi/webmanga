<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
        'comments_seen_at' => 'datetime',
    ];

    /** Bình luận của người khác từ lần gần nhất mở trang bình luận */
    public function newCommentsCount(): int
    {
        return Comment::where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $this->id))
            ->when($this->comments_seen_at, fn ($query, $seen) => $query->where('created_at', '>', $seen))
            ->count();
    }
}
