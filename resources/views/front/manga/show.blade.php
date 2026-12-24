@php
    $chapters = $manga->chapters->sortByDesc('number');
    $first = $chapters->last();
    $newest = $chapters->first();
@endphp
<x-site-layout :title="$manga->title">
    <a href="{{ route('home') }}" class="back-pill">← Danh sách truyện</a>

    <section class="card detail">
        <div class="detail-cover"><x-manga-cover :manga="$manga" :lazy="false" /></div>
        <div class="detail-info">
            <x-status-badge :manga="$manga" />
            <h1 class="detail-title">{{ $manga->title }}</h1>
            <dl class="meta-grid">
                <div>
                    <dt>Tác giả</dt>
                    <dd>{{ $manga->author ?: 'Đang cập nhật' }}</dd>
                </div>
                <div>
                    <dt>Số chương</dt>
                    <dd>{{ $chapters->count() ?: 'Đang cập nhật' }}</dd>
                </div>
                <div>
                    <dt>Lượt đọc</dt>
                    <dd>{{ number_format($manga->views, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Chương mới nhất</dt>
                    <dd>{{ $newest ? 'Chương ' . $newest->number : 'Đang cập nhật' }}</dd>
                </div>
                <div>
                    <dt>Cập nhật</dt>
                    <dd>{{ ($chapters->max('created_at') ?? $manga->updated_at)?->format('d/m/Y') ?? 'Đang cập nhật' }}</dd>
                </div>
                <div>
                    <dt>Ngày đăng</dt>
                    <dd>{{ $manga->created_at?->format('d/m/Y') ?? 'Đang cập nhật' }}</dd>
                </div>
            </dl>

            @if ($manga->genres->isNotEmpty())
                <div class="tag-list">
                    @foreach ($manga->genres as $genre)
                        <a href="{{ route('home', ['genre' => $genre->id]) }}" class="tag">{{ $genre->name }}</a>
                    @endforeach
                </div>
            @endif

            @if ($first)
                <div class="detail-actions">
                    <a href="{{ route('manga.read', [$manga, $first]) }}" class="btn btn-primary">
                        <x-icon name="play" class="icon-sm" />Đọc từ đầu
                    </a>
                    <a href="{{ route('manga.read', [$manga, $newest]) }}" class="btn btn-soft">Chương mới nhất</a>
                </div>
            @endif
        </div>
    </section>

    @if ($manga->description)
        <section class="card">
            <h2 class="card-title"><x-icon name="text" />Giới thiệu</h2>
            <div class="synopsis">{{ $manga->description }}</div>
        </section>
    @endif

    <section class="card">
        <h2 class="card-title"><x-icon name="list" />Danh sách chương <small>{{ $chapters->count() }} chương</small></h2>
        @if ($chapters->isEmpty())
            <div class="empty-state">Truyện chưa có chương nào.</div>
        @else
            <div class="chapter-list">
                @foreach ($chapters as $chapter)
                    <a href="{{ route('manga.read', [$manga, $chapter]) }}" class="chapter-row">
                        <span>Chương {{ $chapter->number }}{{ $chapter->title ? ': ' . $chapter->title : '' }}</span>
                        @if ($chapter->created_at)
                            <time datetime="{{ $chapter->created_at->toDateString() }}">{{ $chapter->created_at->format('d/m/Y') }}</time>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-site-layout>
