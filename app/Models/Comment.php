<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    /** Nhãn dán: tên file trong public/stickers => nhãn hiển thị */
    public const STICKERS = [
        'chao' => 'Chào nha',
        'vui' => 'Vui quá',
        'haha' => 'Haha',
        'yeu' => 'Mê luôn',
        'hong' => 'Hóng chương mới',
        'ngau' => 'Ngầu',
        'bat-ngo' => 'Bất ngờ',
        'ngai' => 'Ngại ghê',
        'buon' => 'Buồn',
        'khoc' => 'Khóc',
        'gian' => 'Giận rồi',
        'ngu' => 'Buồn ngủ',
    ];

    protected $fillable = ['manga_id', 'chapter_id', 'user_id', 'name', 'body', 'sticker'];

    public function manga()
    {
        return $this->belongsTo(Manga::class);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
