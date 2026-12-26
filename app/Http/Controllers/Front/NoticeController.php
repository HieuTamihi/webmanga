<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Chapter;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Thông báo trong chuông: tin của quản trị viên, chương mới của các truyện đang theo dõi và câu trả lời cho bình luận của người đọc.
 * Danh sách theo dõi và mã các bình luận đã gửi nằm trong trình duyệt của người đọc, gửi kèm mỗi lần hỏi, web không lưu lại.
 */
class NoticeController extends Controller
{
    private const DAYS = 30;
    private const LIMIT = 30;

    public function index(Request $request)
    {
        $oldest = now()->subDays(self::DAYS);
        $announcements = Announcement::where('created_at', '>=', $oldest)->latest('id')->take(self::LIMIT)->get()
            ->map(fn (Announcement $item) => $this->notice($item, $item->link, null, $item->body));

        return response()->json(
            $announcements->concat($this->newChapters($this->follows($request), $oldest))
                ->concat($this->replies($request, $oldest))
                ->sortByDesc('at')->take(self::LIMIT)->values()
        );
    }

    /** "12:1790000000,15:1790000500" => [mã truyện => thời điểm bắt đầu theo dõi] */
    private function follows(Request $request): array
    {
        $list = $request->query('theo-doi');
        preg_match_all('/(\d{1,18}):(\d{1,10})(?:,|$)/', is_string($list) ? $list : '', $found, PREG_SET_ORDER);

        return collect($found)->take(100)->mapWithKeys(fn ($pair) => [(int) $pair[1] => (int) $pair[2]])->all();
    }

    /** Các chương cùng truyện thêm trong một ngày gộp thành một thông báo */
    private function newChapters(array $follows, $oldest)
    {
        if (!$follows) {
            return collect();
        }

        return Chapter::with('manga:id,title,cover')
            ->where('created_at', '>=', $oldest)
            ->where(function ($query) use ($follows) {
                foreach ($follows as $manga => $since) {
                    $query->orWhere(fn ($query) => $query->where('manga_id', $manga)->where('created_at', '>', now()->setTimestamp($since)));
                }
            })
            ->latest('id')->take(500)->get(['id', 'manga_id', 'number', 'created_at'])
            ->groupBy(fn (Chapter $chapter) => $chapter->manga_id . $chapter->created_at->timezone('Asia/Ho_Chi_Minh')->toDateString())
            ->map(function ($chapters) {
                $last = $chapters->sortByDesc('number')->first();
                $text = $chapters->count() === 1 ? "có chương {$last->number}" : "có {$chapters->count()} chương mới, tới chương {$last->number}";

                return $this->notice($chapters->sortByDesc('created_at')->first(), route('manga.read', [$last->manga, $last]), $last->manga, $text);
            });
    }

    /** Câu trả lời cho các bình luận gửi từ trình duyệt này, hoặc của tài khoản đang đăng nhập */
    private function replies(Request $request, $oldest)
    {
        $list = $request->query('binh-luan');
        preg_match_all('/\d{1,18}/', is_string($list) ? $list : '', $found);
        $own = array_slice($found[0], 0, 100);
        $user = $request->user()?->id;
        if (!$own && !$user) {
            return collect();
        }

        return Comment::where('created_at', '>=', $oldest)
            ->where(fn ($query) => $query->whereIn('reply_to_id', $own)
                ->when($user, fn ($query) => $query->orWhereHas('replyTo', fn ($query) => $query->where('user_id', $user))))
            // Tự trả lời mình thì không báo
            ->whereNotIn('id', $own)
            ->when($user, fn ($query) => $query->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $user)))
            ->latest('id')->take(self::LIMIT)->get()
            ->map(fn (Comment $reply) => [
                'title' => $reply->name,
                'icon' => $reply->sticker ? asset("stickers/{$reply->sticker}.svg") : null,
            ] + $this->notice($reply, route('comments.show', $reply), null, 'đã trả lời bạn' . ($reply->body ? ': ' . Str::limit($reply->body, 80) : ' bằng nhãn dán')));
    }

    private function notice($source, ?string $url, $manga, string $text): array
    {
        return [
            'title' => $manga?->title,
            'cover' => $manga?->cover,
            'text' => $text,
            'url' => $url,
            'at' => $source->created_at->timestamp,
            'when' => $source->created_at->locale('vi')->diffForHumans(),
        ];
    }
}
