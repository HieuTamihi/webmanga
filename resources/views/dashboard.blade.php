@php
    $filterUrl = fn (?string $key) => route('home', array_filter(['genre' => $genre?->id, 'status' => $key])) . '#stories';
    $tabs = ['' => 'Tất cả'] + \App\Models\Manga::STATUSES;
    $title = collect([$genre?->name, $status ? $tabs[$status] : null])->filter()->join(' - ');
@endphp
<x-site-layout :title="$title">
    @if ($newest->isNotEmpty())
        @push('styles')
            <link rel="stylesheet" href="{{ asset('vendor/swiper/swiper-bundle.min.css') }}">
        @endpush
        @push('scripts')
            <script src="{{ asset('vendor/swiper/swiper-bundle.min.js') }}"></script>
        @endpush

        <section class="newest">
            <div class="container">
                <div class="newest-head">
                    <h1>Truyện mới nhất</h1>
                    <div class="slider-controls">
                        <div class="slider-dots" id="slider-dots"></div>
                        <button type="button" class="slider-btn" id="slider-prev"><x-icon name="left" /></button>
                        <button type="button" class="slider-btn" id="slider-next"><x-icon name="right" /></button>
                    </div>
                </div>

                <div class="swiper newest-slider" id="newest-slider" aria-label="Truyện mới nhất">
                    <div class="swiper-wrapper">
                        @foreach ($newest as $manga)
                            <div class="swiper-slide">
                                <a href="{{ route('manga.show', $manga) }}" class="slide-card">
                                    <x-manga-cover :manga="$manga" :lazy="false" />
                                    <div class="slide-info">
                                        <div class="slide-title">{{ $manga->title }}</div>
                                        <div class="slide-meta">
                                            @if ($manga->author)
                                                <span>{{ $manga->author }}</span>
                                            @endif
                                            <x-view-count :manga="$manga" />
                                        </div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="container stories" id="stories">
        <div class="stories-head">
            <h2>
                {{ $genre->name ?? 'Danh sách truyện' }}
                @if ($genre)
                    <a href="{{ route('home') }}" class="clear-filter" aria-label="Bỏ lọc thể loại" title="Bỏ lọc thể loại"><x-icon name="close" class="icon-sm" /></a>
                @endif
            </h2>
            <nav class="tabs" aria-label="Lọc theo trạng thái">
                @foreach ($tabs as $key => $label)
                    <a href="{{ $filterUrl($key) }}" @class(['active' => $key === (string) $status])
                        @if ($key === (string) $status) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if ($stories->isEmpty())
            <p class="empty-state">{{ $title ? 'Chưa có truyện nào ở mục này.' : 'Chưa có truyện nào.' }}</p>
        @else
            <div class="story-grid">
                @foreach ($stories as $manga)
                    <a href="{{ route('manga.show', $manga) }}" class="story">
                        <div class="story-cover"><x-manga-cover :manga="$manga" /></div>
                        <h3 class="story-title">{{ $manga->title }}</h3>
                        <p class="story-chapter">{{ $manga->chapters_max_number ? 'Chương ' . $manga->chapters_max_number : 'Chưa có chương' }}</p>
                        <x-manga-status :manga="$manga" />
                    </a>
                @endforeach
            </div>
            {{ $stories->links('front.pagination') }}
        @endif
    </section>
</x-site-layout>
