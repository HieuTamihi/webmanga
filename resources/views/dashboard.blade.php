@php
    $heading = match (true) {
        (bool) $genre => 'Thể loại: ' . $genre->name,
        (bool) $status => 'Truyện ' . mb_strtolower(\App\Models\Manga::STATUSES[$status]),
        default => null,
    };
@endphp
<x-site-layout :title="$heading" sidebar>
    @if ($ranking->isNotEmpty())
        <section class="featured">
            <div class="featured-head">
                <span class="featured-eyebrow">Đọc nhiều nhất</span>
                <h1>Bảng xếp hạng</h1>
            </div>

            {{-- Máy tính: bục 3 truyện --}}
            <div class="podium">
                @foreach ($ranking->take(3) as $manga)
                    <a href="{{ route('manga.show', $manga) }}" class="podium-item rank-{{ $loop->iteration }}">
                        <div class="podium-num">0{{ $loop->iteration }}</div>
                        <div class="podium-cover"><x-manga-cover :manga="$manga" :lazy="false" /></div>
                        <div class="podium-title">{{ $manga->title }}</div>
                        @if ($manga->author)
                            <div class="podium-meta">{{ $manga->author }}</div>
                        @endif
                        <x-view-count :manga="$manga" />
                    </a>
                @endforeach
            </div>

            {{-- Điện thoại: danh sách dọc --}}
            <div class="rank-list">
                @foreach ($ranking as $manga)
                    <a href="{{ route('manga.show', $manga) }}" class="rank-item">
                        <span class="rank-num">0{{ $loop->iteration }}</span>
                        <span class="rank-thumb"><x-manga-cover :manga="$manga" /></span>
                        <span class="rank-info">
                            <span class="rank-title">{{ $manga->title }}</span>
                            <span class="podium-meta">{{ $manga->author }} <x-view-count :manga="$manga" /></span>
                        </span>
                        <x-icon name="right" class="icon-sm" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section id="latest">
        @if ($heading)
            <a href="{{ route('home') }}" class="back-pill">← Danh sách truyện</a>
        @endif
        <h2 class="section-title">{{ $heading ?? 'Mới nhất' }}</h2>

        @if ($latest->isEmpty())
            <div class="empty-state">{{ $heading ? 'Chưa có truyện nào ở mục này.' : 'Chưa có truyện nào.' }}</div>
        @else
            <div class="story-grid">
                @foreach ($latest as $manga)
                    <a href="{{ route('manga.show', $manga) }}" class="story-card">
                        <div class="story-cover">
                            <x-manga-cover :manga="$manga" />
                            <x-status-badge :manga="$manga" class="cover-status" />
                            <span class="cover-count" title="{{ $manga->chapters_count }} chương">
                                <x-icon name="list" />{{ $manga->chapters_count }}
                            </span>
                        </div>
                        <h3 class="story-title">{{ $manga->title }}</h3>
                    </a>
                @endforeach
            </div>
            {{ $latest->links('front.pagination') }}
        @endif
    </section>
</x-site-layout>
