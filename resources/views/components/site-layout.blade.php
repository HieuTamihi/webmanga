@props(['title' => null, 'reader' => false])
@php
    $setting = \App\Models\Setting::first();
    $siteTitle = $setting?->site_title ?: 'MangaVerse';
    $logoUrl = $setting?->logo ? asset('storage/' . $setting->logo) : null;
    $genres = \App\Models\Genre::orderBy('name')->get();
    $activeGenre = request()->routeIs('home', 'dashboard') ? (int) request('genre') : 0;
    $asset = fn (string $path) => asset($path) . '?v=' . filemtime(public_path($path));
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' - ' . $siteTitle : $siteTitle }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <script>
        // Chạy trước khi vẽ trang để không bị chớp màu. Trang đọc nhớ màu nền riêng.
        document.documentElement.dataset.theme =
            @if ($reader) localStorage.getItem('readerTheme') || @endif
            localStorage.getItem('theme') ||
            (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@600;700&display=swap">
    @stack('styles')
    <link rel="stylesheet" href="{{ $asset('css/site.css') }}">
</head>

<body @class(['page-reader' => $reader])>
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="">
                @else
                    <img src="{{ asset('logo-vit.svg') }}" alt="" width="120" height="124" class="duck">
                @endif
                <span>{{ $siteTitle }}</span>
            </a>

            <div class="search-box">
                <x-icon name="search" />
                <input type="search" class="search-input" id="search-input" placeholder="Tìm truyện hoặc tác giả"
                    aria-label="Tìm truyện hoặc tác giả" autocomplete="off" data-search-url="{{ route('search') }}"
                    data-manga-url="{{ route('manga.show', '__ID__') }}">
                <div class="popover search-results" id="search-results" hidden></div>
            </div>

            <nav class="site-nav" aria-label="Trang chính">
                    <div @class(['dropdown', 'narrow' => $genres->isEmpty()])>
                        <button type="button" class="header-btn" id="genre-toggle" aria-controls="genre-panel"
                            aria-expanded="false"><span class="wide">Thể loại</span><span class="narrow">Menu</span> <x-icon name="down" class="icon-sm" /></button>
                        <div class="popover genre-panel" id="genre-panel" hidden>
                            <div class="narrow menu-links">
                                <a href="{{ route('home') }}#xep-hang">Xếp hạng</a>
                                <a href="{{ route('about') }}">Giới thiệu</a>
                            </div>
                            @foreach ($genres as $genre)
                                <a href="{{ route('home', ['genre' => $genre->id]) }}"
                                    @class(['active' => $activeGenre === $genre->id])>{{ $genre->name }}</a>
                            @endforeach
                        </div>
                    </div>
                <a href="{{ route('home') }}#xep-hang" class="header-btn wide">Xếp hạng</a>
                <a href="{{ route('about') }}" class="header-btn wide">Giới thiệu</a>
            </nav>

            <div class="header-actions">
                @unless ($reader)
                    <button type="button" class="header-btn" id="theme-toggle" aria-label="Chuyển giao diện sáng / tối"
                        title="Chuyển giao diện sáng / tối">
                        <x-icon name="moon" class="icon-moon" />
                        <x-icon name="sun" class="icon-sun" />
                    </button>
                @endunless
                <div class="dropdown">
                    <button type="button" class="header-btn" id="notice-toggle" aria-label="Thông báo" title="Thông báo"
                        aria-controls="notice-panel" aria-expanded="false" data-url="{{ route('notices') }}" data-now="{{ now()->timestamp }}" data-duck="{{ asset('stickers/chao.svg') }}">
                        <x-icon name="bell" /><span class="notice-count" id="notice-count" hidden></span>
                    </button>
                    <div class="popover notice-panel" id="notice-panel" hidden>
                        <h2>Thông báo</h2>
                        <div id="notice-list"></div>
                        <p class="notice-empty" id="notice-empty">Chưa có gì mới. Truyện bạn đọc hoặc bấm Theo dõi sẽ báo ở đây khi có chương mới.</p>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main>{{ $slot }}</main>

    <footer class="site-footer">
        <div class="container">
            <span>{{ $siteTitle }} © {{ date('Y') }}</span>
            <nav class="footer-links" aria-label="Chân trang">
                <a href="{{ route('home') }}#xep-hang">Xếp hạng</a>
                <a href="{{ route('about') }}">Giới thiệu</a>
                <a href="{{ route('privacy') }}">Chính sách bảo mật</a>
                @if (auth()->user()?->is_admin)
                    <a href="{{ route('admin.dashboard') }}">Quản trị</a>
                @endif
            </nav>
            @unless ($reader)
                <label>Hiệu ứng nền
                    <select class="select" id="effect-select">
                        @foreach (['off' => 'Tắt', 'petals' => 'Cánh hoa', 'leaves' => 'Lá rơi', 'bubbles' => 'Bọt nước', 'snow' => 'Tuyết rơi'] as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
        </div>
    </footer>
    @unless ($reader)
        <canvas class="site-effect" id="site-effect" aria-hidden="true"></canvas>
    @endunless

    @stack('scripts')
    <script src="{{ $asset('js/site.js') }}"></script>
</body>

</html>
