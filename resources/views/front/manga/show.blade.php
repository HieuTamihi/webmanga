@php
    $chapters = $manga->chapters->sortByDesc('number');
    $first = $chapters->last();
    $newest = $chapters->first();
    $updatedAt = $chapters->max('created_at') ?? $manga->updated_at;
@endphp
<x-site-layout :title="$manga->title">
    <section class="manga-hero">
        @if ($manga->cover)
            <div class="manga-backdrop" aria-hidden="true"><img src="{{ $manga->cover }}" alt=""></div>
        @endif
        <div class="container">
            <div class="manga-cover"><x-manga-cover :manga="$manga" :lazy="false" /></div>
            <div class="manga-info">
                <x-manga-status :manga="$manga" />
                <h1>{{ $manga->title }}</h1>
                <div class="manga-facts">
                    @if ($manga->author)
                        <span>{{ $manga->author }}</span>
                    @endif
                    <span>{{ $chapters->count() }} chương</span>
                    <span>{{ number_format($manga->views, 0, ',', '.') }} lượt đọc</span>
                    <a href="#binh-luan">{{ $manga->comments()->count() }} bình luận</a>
                </div>
                @if ($manga->genres->isNotEmpty())
                    <div class="tag-list">
                        @foreach ($manga->genres as $genre)
                            <a href="{{ route('home', ['genre' => $genre->id]) }}">{{ $genre->name }}</a>
                        @endforeach
                    </div>
                @endif
                <div class="manga-actions">
                    @if ($first)
                        <a href="{{ route('manga.read', [$manga, $first]) }}" class="btn btn-primary">Đọc từ đầu</a>
                        @if (!$newest->is($first))
                            <a href="{{ route('manga.read', [$manga, $newest]) }}" class="btn">Đọc chương {{ $newest->number }}</a>
                        @endif
                    @endif
                    <button type="button" class="btn follow-btn" id="follow" data-manga="{{ $manga->id }}" aria-pressed="false"><x-icon name="bell" /><span>Theo dõi</span></button>
                </div>
            </div>
        </div>
    </section>

    <div class="container manga-body">
        <aside class="manga-about">
            <h2>Giới thiệu</h2>
            <div class="synopsis">{{ $manga->description ?: 'Truyện chưa có phần giới thiệu.' }}</div>
            <dl class="manga-dates">
                <dt>Cập nhật</dt>
                <dd>{{ $updatedAt?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') ?? '—' }}</dd>
                <dt>Ngày đăng</dt>
                <dd>{{ $manga->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') ?? '—' }}</dd>
            </dl>
        </aside>

        <section>
            <h2>Danh sách chương</h2>
            <div class="chapter-list">
            @forelse ($chapters as $chapter)
                <a href="{{ route('manga.read', [$manga, $chapter]) }}" class="chapter-row">
                    <b>Chương {{ $chapter->number }}</b>
                    <span>{{ $chapter->title }}</span>
                    @if ($chapter->created_at)
                        <time datetime="{{ $chapter->created_at->timezone('Asia/Ho_Chi_Minh')->toDateString() }}">{{ $chapter->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</time>
                    @endif
                </a>
            @empty
                <p class="empty-state">Truyện chưa có chương nào.</p>
            @endforelse
            </div>
        </section>
    </div>

    <x-comments :manga="$manga" :comments="$comments" />
</x-site-layout>
