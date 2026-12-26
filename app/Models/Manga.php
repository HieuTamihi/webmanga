<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    /** Ảnh bìa tải lên máy chủ chỉ lưu đường dẫn; trả về link đầy đủ để hiển thị */
    public function getCoverAttribute(?string $cover): ?string
    {
        return !$cover || Str::startsWith($cover, ['http://', 'https://']) ? $cover : asset('storage/' . $cover);
    }

    /** Hôm nay theo giờ Việt Nam, để bảng xếp hạng ngày và nhãn "Mới" sang ngày lúc 0 giờ */
    public static function today(): Carbon
    {
        return now('Asia/Ho_Chi_Minh')->startOfDay();
    }

    public function addView(): void
    {
        // Lượt đọc không phải là một lần cập nhật truyện nên giữ nguyên updated_at
        static::withoutTimestamps(fn () => $this->increment('views'));
        DB::table('manga_daily_views')->upsert(
            ['manga_id' => $this->id, 'date' => static::today()->toDateString(), 'views' => 1],
            ['manga_id', 'date'],
            ['views' => DB::raw('manga_daily_views.views + 1')]
        );
    }

    /**
     * Truyện được đọc nhiều nhất hôm nay ('day'), tháng này ('month') hoặc năm nay ('year').
     * Số lượt trong kỳ nằm ở thuộc tính period_views.
     */
    public static function mostRead(string $period, int $limit = 10): Collection
    {
        $views = DB::table('manga_daily_views')
            ->selectRaw('manga_id, SUM(views) as period_views')
            ->where('date', '>=', static::today()->startOf($period)->toDateString())
            ->groupBy('manga_id');

        return static::query()
            ->select('mangas.*', 'ranking.period_views')
            ->joinSub($views, 'ranking', 'ranking.manga_id', '=', 'mangas.id')
            ->orderByDesc('ranking.period_views')
            ->orderByDesc('mangas.id')
            ->take($limit)
            ->get();
    }

    /** Nạp vài chương mới nhất của từng truyện vào quan hệ latestChapters, chỉ bằng một câu truy vấn */
    public static function loadLatestChapters(Collection $mangas, int $limit = 2): void
    {
        $ranked = Chapter::select('id', 'manga_id', 'number', 'created_at')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY manga_id ORDER BY number DESC, id DESC) as position')
            ->whereIn('manga_id', $mangas->modelKeys());
        $chapters = Chapter::fromSub($ranked, 'chapters')
            ->where('position', '<=', $limit)
            ->orderBy('position')
            ->get()
            ->groupBy('manga_id');

        $mangas->each(fn (Manga $manga) => $manga->setRelation('latestChapters', $chapters->get($manga->id, new Collection())));
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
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
