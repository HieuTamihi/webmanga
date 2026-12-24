@php
    $heading = match (true) {
        (bool) $genre => 'Thể loại: ' . $genre->name,
        (bool) $status => 'Truyện ' . mb_strtolower(\App\Models\Manga::STATUSES[$status]),
        default => null,
    };
@endphp
<x-site-layout :title="$heading" sidebar>
    @if ($newest->isNotEmpty())
        @push('styles')
            <link rel="stylesheet" href="{{ asset('vendor/swiper/swiper-bundle.min.css') }}">
        @endpush
        @push('scripts')
            <script src="{{ asset('vendor/swiper/swiper-bundle.min.js') }}"></script>
        @endpush

        <section class="featured">
            <div class="featured-head">
                <span class="featured-eyebrow">Vừa lên kệ</span>
                <h1>Truyện mới nhất</h1>
            </div>

            <div class="swiper newest-slider" id="newest-slider" aria-label="Truyện mới nhất">
                <div class="swiper-wrapper">
                    @foreach ($newest as $manga)
                        <div class="swiper-slide">
                            <a href="{{ route('manga.show', $manga) }}" class="slide-card">
                                <div class="slide-cover">
                                    <x-manga-cover :manga="$manga" :lazy="false" />
                                    <x-status-badge :manga="$manga" class="cover-status" />
                                </div>
                                <div class="slide-title">{{ $manga->title }}</div>
                                @if ($manga->author)
                                    <div class="slide-author">{{ $manga->author }}</div>
                                @endif
                                <x-view-count :manga="$manga" />
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="slider-controls">
                <button type="button" class="slider-btn" id="slider-prev"><x-icon name="left" /></button>
                <div class="slider-dots" id="slider-dots"></div>
                <button type="button" class="slider-btn" id="slider-next"><x-icon name="right" /></button>
            </div>
        </section>
    @endif

    <section id="stories">
        @if ($heading)
            <a href="{{ route('home') }}" class="back-pill">← Danh sách truyện</a>
        @endif
        <h2 class="section-title">{{ $heading ?? 'Danh sách truyện' }}</h2>

        @if ($stories->isEmpty())
            <div class="empty-state">{{ $heading ? 'Chưa có truyện nào ở mục này.' : 'Chưa có truyện nào.' }}</div>
        @else
            <div class="story-grid">
                @foreach ($stories as $manga)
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
            {{ $stories->links('front.pagination') }}
        @endif
    </section>
</x-site-layout>
