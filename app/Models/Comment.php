<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    /** Các bộ nhãn dán: tên bộ => [tên file trong public/stickers => nhãn hiển thị] */
    public const STICKER_PACKS = [
        'Vịt vàng' => [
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
        ],
        'Mèo xám' => [
            'meo-chao' => 'Mèo chào',
            'meo-thich' => 'Mèo mê tít',
            'meo-quay' => 'Mèo quẩy',
            'meo-doi' => 'Mèo đói',
            'meo-khinh' => 'Mèo liếc',
            'meo-soc' => 'Mèo sốc',
            'meo-khoc' => 'Mèo khóc',
            'meo-ngu' => 'Mèo ngủ',
        ],
        'Ma nhỏ' => [
            'ma-hu' => 'Hù!',
            'ma-cuoi' => 'Ma cười xỉu',
            'ma-yeu' => 'Ma thả tim',
            'ma-doc' => 'Ma đọc truyện khuya',
            'ma-ngai' => 'Ma ngại',
            'ma-xiu' => 'Ma xỉu ngang',
            'ma-khoc' => 'Ma khóc nhè',
            'ma-gian' => 'Ma nổi giận',
        ],
        'Trà sữa' => [
            'tra-vui' => 'Trà sữa vui',
            'tra-moi' => 'Mời trà sữa',
            'tra-yeu' => 'Nghiện trà sữa',
            'tra-ngau' => 'Trà sữa ngầu',
            'tra-lac' => 'Lắc đều nào',
            'tra-nong' => 'Nóng hổi',
            'tra-lanh' => 'Lạnh quá',
            'tra-het' => 'Hết trà sữa rồi',
        ],
        'Chữ' => [
            'chu-hong' => 'Hóng quá',
            'chu-dinh' => 'Đỉnh của chóp',
            'chu-tiep' => 'Ra tiếp đi',
            'chu-thuyen' => 'Đẩy thuyền',
            'chu-ua' => 'Ủa alo',
            'chu-xiu' => 'Xỉu ngang',
            'chu-cuu' => 'Hết cứu',
            'chu-spoil' => 'Cấm spoil',
        ],
    ];

    /** Mọi nhãn dán, không chia bộ */
    public const STICKERS = self::STICKER_PACKS['Vịt vàng']
        + self::STICKER_PACKS['Mèo xám']
        + self::STICKER_PACKS['Ma nhỏ']
        + self::STICKER_PACKS['Trà sữa']
        + self::STICKER_PACKS['Chữ'];

    /** Số bình luận gốc trên một trang */
    public const PER_PAGE = 15;

    protected $fillable = ['manga_id', 'chapter_id', 'user_id', 'parent_id', 'reply_to_id', 'name', 'body', 'sticker'];

    protected static function booted(): void
    {
        // Xoá bình luận gốc thì xoá luôn các câu trả lời bên dưới
        static::deleting(fn (Comment $comment) => $comment->replies()->delete());
    }

    /** Link tới đúng bình luận này ở trang truyện, hoặc ở trang đọc nếu $chapter là chương chứa nó */
    public function link(?Chapter $chapter = null): string
    {
        $target = $chapter ?? $this->manga;
        $newer = $target->comments()->whereNull('parent_id')->where('id', '>', $this->parent_id ?? $this->id)->count();
        $page = intdiv($newer, self::PER_PAGE) + 1;
        $query = $page > 1 ? ['trang-binh-luan' => $page] : [];

        return ($chapter ? route('manga.read', [$this->manga_id, $chapter] + $query) : route('manga.show', [$this->manga_id] + $query))
            . "#binh-luan-{$this->id}";
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id')->orderBy('id');
    }

    public function replyTo()
    {
        return $this->belongsTo(Comment::class, 'reply_to_id');
    }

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
