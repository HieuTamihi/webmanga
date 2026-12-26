@props(['manga', 'comments', 'chapter' => null])
<section class="container comments" id="binh-luan">
    <div class="section-head"><h2>{{ $chapter ? 'Bình luận chương ' . $chapter->number : 'Bình luận' }} <span class="count">{{ ($chapter ?? $manga)->comments()->count() }}</span></h2></div>

    <form action="{{ route('comments.store', $manga) }}" method="POST" class="comment-form" id="comment-form">
        @csrf
        @if ($chapter)
            <input type="hidden" name="chapter" value="{{ $chapter->id }}">
        @endif
        <input type="hidden" name="reply_to" value="{{ old('reply_to') }}">
        <p class="replying" id="replying" hidden>Đang trả lời <b></b> <button type="button" class="link-btn" id="reply-cancel">Huỷ</button></p>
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
                            {{-- #tinh: hình đứng yên, vì cả bộ cùng chuyển động làm khựng trang khi cuộn --}}
                            <img src="{{ asset("stickers/{$key}.svg") }}?tinh#tinh" alt="{{ $label }}" width="60" height="62" loading="lazy">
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
            <span class="form-ok" role="status" data-commented="{{ session('commented') }}">Đã gửi bình luận.</span>
        @endif
    </form>

    @forelse ($comments as $comment)
        <x-comment-item :comment="$comment" :chapter="$chapter" />
    @empty
        <div class="empty-state"><x-duck name="hong" /> Chưa có bình luận nào. Bạn mở hàng nhé!</div>
    @endforelse
    {{ $comments->links('front.pagination') }}
</section>
