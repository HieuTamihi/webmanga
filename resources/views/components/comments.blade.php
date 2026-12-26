@props(['manga', 'comments', 'chapter' => null])
@php($stickers = \App\Models\Comment::STICKERS)
<section class="container comments" id="binh-luan">
    <div class="section-head"><h2>{{ $chapter ? 'Bình luận chương ' . $chapter->number : 'Bình luận' }} <span class="count">{{ $comments->total() }}</span></h2></div>

    <form action="{{ route('comments.store', $manga) }}" method="POST" class="comment-form" id="comment-form">
        @csrf
        @if ($chapter)
            <input type="hidden" name="chapter" value="{{ $chapter->id }}">
        @endif
        @auth
            <p class="comment-as">Bình luận với tên <b>{{ auth()->user()->name }}</b></p>
        @else
            <input type="text" name="name" class="field" value="{{ old('name', session('comment_name')) }}" placeholder="Tên của bạn"
                aria-label="Tên của bạn" maxlength="50" autocomplete="nickname" required>
        @endauth
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <textarea name="body" class="field" rows="3" maxlength="1000" placeholder="{{ $chapter ? 'Bạn thấy chương này thế nào?' : 'Bạn thấy truyện thế nào?' }}" aria-label="Nội dung bình luận">{{ old('body') }}</textarea>

        <fieldset class="sticker-picker">
            <legend>Nhãn dán</legend>
            {{-- Các thẻ chỉ hiện khi có JavaScript; không có thì mọi bộ xếp nối nhau --}}
            <div class="sticker-tabs" role="tablist" aria-label="Bộ nhãn dán" hidden>
                @foreach (\App\Models\Comment::STICKER_PACKS as $pack => $items)
                    <button type="button" role="tab" id="sticker-tab-{{ $loop->index }}" aria-controls="sticker-pack-{{ $loop->index }}" aria-selected="false">{{ $pack }}</button>
                @endforeach
            </div>
            @foreach (\App\Models\Comment::STICKER_PACKS as $pack => $items)
                <div class="sticker-pack" id="sticker-pack-{{ $loop->index }}">
                    @foreach ($items as $key => $label)
                        <label title="{{ $label }}">
                            <input type="radio" name="sticker" value="{{ $key }}" @checked(old('sticker') === $key)>
                            <img src="{{ asset("stickers/{$key}.svg") }}" alt="{{ $label }}" width="60" height="62" loading="lazy">
                        </label>
                    @endforeach
                </div>
            @endforeach
        </fieldset>

        @foreach ($errors->all() as $message)
            <p class="form-error" role="alert">{{ $message }}</p>
        @endforeach
        <button type="submit" class="btn btn-primary">Gửi bình luận</button>
        @if (session('commented'))
            <span class="form-ok" role="status">Đã gửi bình luận.</span>
        @endif
    </form>

    @forelse ($comments as $comment)
        <article class="comment">
            <span class="avatar" style="--hue: {{ crc32($comment->name) % 360 }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($comment->name, 0, 1)) }}</span>
            <div class="comment-main">
                <header>
                    <b>{{ $comment->name }}</b>
                    @if ($comment->user?->is_admin)
                        <span class="admin-tag">Quản trị viên</span>
                    @endif
                    @if (!$chapter && $comment->chapter)
                        <a href="{{ route('manga.read', [$manga, $comment->chapter]) }}" class="comment-chapter">Chương {{ $comment->chapter->number }}</a>
                    @endif
                    <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('vi')->diffForHumans() }}</time>
                    @if (auth()->user()?->is_admin)
                        <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST" onsubmit="return confirm('Xoá bình luận này?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-btn">Xoá</button>
                        </form>
                    @endif
                </header>
                @if ($comment->body)
                    <p>{{ $comment->body }}</p>
                @endif
                @if (isset($stickers[$comment->sticker]))
                    <img src="{{ asset("stickers/{$comment->sticker}.svg") }}" alt="Nhãn dán: {{ $stickers[$comment->sticker] }}" class="comment-sticker" width="116" height="120" loading="lazy">
                @endif
            </div>
        </article>
    @empty
        <div class="empty-state"><x-duck name="hong" /> Chưa có bình luận nào. Bạn mở hàng nhé!</div>
    @endforelse
    {{ $comments->links('front.pagination') }}
</section>
