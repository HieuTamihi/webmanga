<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Manga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    /**
     * Readers may comment without an account; signed-in users comment under their account name.
     */
    public function store(Request $request, Manga $manga)
    {
        // Bình luận ở trang đọc thì gắn với chương đó và quay lại đúng chương
        $chapter = $request->filled('chapter') ? $manga->chapters()->findOrFail($request->integer('chapter')) : null;
        $back = redirect()
            ->to($chapter ? route('manga.read', [$manga, $chapter]) : route('manga.show', $manga))
            ->withFragment('binh-luan');

        // Ô ẩn với người thật, chỉ máy gửi spam mới điền
        if ($request->filled('website')) {
            return $back;
        }

        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'name' => [$user ? 'exclude' : 'required', 'string', 'max:50'],
            'body' => ['nullable', 'required_without:sticker', 'string', 'max:1000'],
            'sticker' => ['nullable', Rule::in(array_keys(Comment::STICKERS))],
            'reply_to' => ['nullable', 'integer', Rule::exists('comments', 'id')->where('manga_id', $manga->id)],
        ], [
            'name.required' => 'Bạn chưa nhập tên.',
            'name.max' => 'Tên dài tối đa 50 ký tự.',
            'body.required_without' => 'Hãy viết gì đó hoặc chọn một nhãn dán.',
            'body.max' => 'Bình luận dài tối đa 1000 ký tự.',
            'sticker.in' => 'Nhãn dán này không có.',
            'reply_to.*' => 'Bình luận bạn trả lời đã bị xoá.',
        ]);
        if ($validator->fails()) {
            // Đang trả lời thì quay lại đúng trang có bình luận đó để mở lại khung nhập
            $target = $validator->errors()->has('reply_to') ? null : Comment::find($request->input('reply_to'));
            if ($target) {
                $back = redirect()->to($target->link($chapter && $target->chapter_id === $chapter->id ? $chapter : null));
            }

            return $back->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        // Câu trả lời luôn nằm dưới bình luận gốc và thuộc cùng chương với nó
        $target = isset($data['reply_to']) ? Comment::find($data['reply_to']) : null;
        $comment = $manga->comments()->create([
            'chapter_id' => $target ? $target->chapter_id : $chapter?->id,
            'parent_id' => $target ? $target->parent_id ?? $target->id : null,
            'reply_to_id' => $target?->id,
            'user_id' => $user?->id,
            'name' => $user ? mb_substr($user->name, 0, 50) : $data['name'],
            'body' => $data['body'] ?? null,
            'sticker' => $data['sticker'] ?? null,
        ]);
        if (!$user) {
            $request->session()->put('comment_name', $data['name']);
        }

        // Trình duyệt nhớ mã này để chuông báo khi có người trả lời
        $inChapter = $chapter && $comment->chapter_id === $chapter->id ? $chapter : null;

        return redirect()->to($comment->link($inChapter))->with('commented', $comment->id);
    }

    /** Mở đúng trang có bình luận, dùng cho thông báo và trang quản trị */
    public function show(Comment $comment)
    {
        return redirect()->to($comment->link());
    }
}
