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
            <div class="newest-backdrop" id="newest-backdrop" aria-hidden="true"></div>
            <div class="container">
                <div class="newest-head">
                    <h1>Truyện mới nhất</h1>
                    <div class="slider-controls" @if ($newest->count() === 1) hidden @endif>
                        <div class="slider-dots" id="slider-dots"></div>
                        <button type="button" class="slider-btn" id="slider-prev"><x-icon name="left" /></button>
                        <button type="button" class="slider-btn" id="slider-next"><x-icon name="right" /></button>
                    </div>
                </div>

                @if ($newest->count() === 1)
                    {{-- Mới có một truyện thì giới thiệu hẳn truyện đó thay cho slide --}}
                    @php($only = $newest->first())
                    <div class="spotlight">
                        <a href="{{ route('manga.show', $only) }}" class="slide-card"><x-manga-cover :manga="$only" :lazy="false" /></a>
                        <div>
                            <x-manga-status :manga="$only" />
                            <h2>{{ $only->title }}</h2>
                            @if ($only->author)
                                <p>{{ $only->author }}</p>
                            @endif
                            <p class="spotlight-text">{{ $only->description }}</p>
                            <a href="{{ route('manga.show', $only) }}" class="btn btn-primary">Xem truyện</a>
                        </div>
                    </div>
                @else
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
                @endif
            </div>
        </section>
    @endif


    <div class="container home-columns">
    <section class="stories" id="stories">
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
            <p class="empty-state"><x-duck name="hong" /> {{ $title ? 'Chưa có truyện nào ở mục này.' : 'Chưa có truyện nào.' }}</p>
        @else
            <div class="story-grid">
                @foreach ($stories as $manga)
                    <article class="story">
                        <a href="{{ route('manga.show', $manga) }}">
                        <div class="story-cover">
                            <x-manga-cover :manga="$manga" />
                        </div>
                        <h3 class="story-title">{{ $manga->title }}</h3>
                        </a>
                        <x-manga-status :manga="$manga" />
                        <div class="story-chapters">
                            @forelse ($manga->latestChapters as $chapter)
                                <a href="{{ route('manga.read', [$manga, $chapter]) }}" class="chapter-btn">
                                    <span>Chương {{ $chapter->number }}</span>
                                    @if ($chapter->is_new)
                                        <b class="new-tag">Mới</b>
                                    @endif
                                </a>
                            @empty
                                <span class="story-chapter">Chưa có chương</span>
                            @endforelse
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $stories->links('front.pagination') }}
        @endif
    </section>

    <x-ranking :rankings="$rankings" />
    </div>
</x-site-layout>
