@props(['comment', 'chapter' => null])
@php($stickers = \App\Models\Comment::STICKERS)
<article @class(['comment', 'reply' => $comment->parent_id]) id="binh-luan-{{ $comment->id }}">
    <span class="avatar" style="--hue: {{ crc32($comment->name) % 360 }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($comment->name, 0, 1)) }}</span>
    <div class="comment-main">
        <header>
            <b>{{ $comment->name }}</b>
            @if ($comment->user?->is_admin)
                <span class="admin-tag">Quản trị viên</span>
            @endif
            @if (!$chapter && !$comment->parent_id && $comment->chapter)
                <a href="{{ route('manga.read', [$comment->manga_id, $comment->chapter]) }}" class="comment-chapter">Chương {{ $comment->chapter->number }}</a>
            @endif
            <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('vi')->diffForHumans() }}</time>
        </header>
        @if ($comment->parent_id && $comment->reply_to_id !== $comment->parent_id && $comment->replyTo)
            <a href="#binh-luan-{{ $comment->reply_to_id }}" class="reply-to">Trả lời {{ $comment->replyTo->name }}</a>
        @endif
        @if ($comment->body)
            <p>{{ $comment->body }}</p>
        @endif
        @if (isset($stickers[$comment->sticker]))
            <img src="{{ asset("stickers/{$comment->sticker}.svg") }}" alt="Nhãn dán: {{ $stickers[$comment->sticker] }}" class="comment-sticker" width="116" height="120" loading="lazy">
        @endif
        <div class="comment-tools">
            {{-- Cần JavaScript để đưa khung nhập xuống đây --}}
            <button type="button" class="link-btn" data-reply="{{ $comment->id }}" data-name="{{ $comment->name }}" hidden>Trả lời</button>
            @if (auth()->user()?->is_admin)
                <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST"
                    onsubmit="return confirm('{{ $comment->parent_id ? 'Xoá câu trả lời này?' : 'Xoá bình luận này và mọi câu trả lời bên dưới?' }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="link-btn">Xoá</button>
                </form>
            @endif
        </div>
        @if (!$comment->parent_id && $comment->replies->isNotEmpty())
            @php($shown = $comment->replies->take(3))
            @php($more = $comment->replies->skip(3))
            <div class="replies">
                @foreach ($shown as $reply)
                    <x-comment-item :comment="$reply" :chapter="$chapter" />
                @endforeach
                @if ($more->isNotEmpty())
                    <details>
                        <summary>Xem thêm {{ $more->count() }} câu trả lời</summary>
                        @foreach ($more as $reply)
                            <x-comment-item :comment="$reply" :chapter="$chapter" />
                        @endforeach
                    </details>
                @endif
            </div>
        @endif
    </div>
</article>
