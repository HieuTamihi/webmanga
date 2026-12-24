@props(['title' => null, 'sidebar' => false, 'reader' => false])
@php
    $setting = \App\Models\Setting::first();
    $siteTitle = $setting?->site_title ?: 'MangaVerse';
    $logoUrl = $setting?->logo ? asset('storage/' . $setting->logo) : null;
    $genres = \App\Models\Genre::orderBy('name')->get();
    $onHome = request()->routeIs('home', 'dashboard');
    $activeGenre = $onHome ? (int) request('genre') : 0;
    $activeStatus = $onHome && !$activeGenre ? request('status') : null;
    $statusIcons = ['ongoing' => 'clock', 'completed' => 'check', 'upcoming' => 'hourglass'];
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
        // Chạy trước khi vẽ trang để không bị chớp màu
        (() => {
            const theme = localStorage.getItem('theme');
            const dark = theme ? theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
            @if ($reader)
                document.documentElement.dataset.reader = localStorage.getItem('readerTheme') || (dark ? 'dark' : 'light');
            @endif
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lora:wght@400;600&family=Nunito:wght@400;700;800&display=swap">
    @stack('styles')
    <link rel="stylesheet" href="{{ $asset('css/site.css') }}">
</head>

<body @class(['page-reader' => $reader])>
    <div class="site-bg" aria-hidden="true"></div>
    @unless ($reader)
        <canvas class="site-effect" id="site-effect" aria-hidden="true"></canvas>
    @endunless

    <header class="site-header">
        <div class="header-inner">
            @isset($back)
                {{ $back }}
            @else
                <button type="button" class="icon-btn only-mobile" id="sidebar-open" aria-label="Mở menu"
                    aria-controls="sidebar" aria-expanded="false">
                    <x-icon name="menu" />
                </button>
            @endisset

            <a href="{{ route('home') }}" class="brand">
                <span class="brand-avatar">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="">
                    @else
                        <x-icon name="book" />
                    @endif
                </span>
                <span class="brand-name">{{ $siteTitle }}</span>
            </a>

            <nav class="header-nav" aria-label="Điều hướng chính">
                <a href="{{ route('home') }}#stories" class="nav-link"><x-icon name="book" class="icon-sm" />Danh sách truyện</a>
                @if ($genres->isNotEmpty())
                    <div class="dropdown">
                        <button type="button" @class(['nav-link', 'active' => $activeGenre]) id="genre-toggle"
                            aria-controls="genre-panel" aria-expanded="false">
                            <x-icon name="layers" class="icon-sm" />Thể loại
                        </button>
                        <div class="dropdown-panel" id="genre-panel" hidden>
                            @foreach ($genres as $genre)
                                <a href="{{ route('home', ['genre' => $genre->id]) }}"
                                    @class(['tag', 'active' => $activeGenre === $genre->id])>{{ $genre->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            <div class="search-box">
                <x-icon name="search" class="icon-sm" />
                <input type="search" class="search-input" id="search-input" placeholder="Tìm truyện, tác giả..."
                    aria-label="Tìm truyện hoặc tác giả" autocomplete="off" data-search-url="{{ route('search') }}"
                    data-manga-url="{{ route('manga.show', '__ID__') }}">
                <div class="search-results" id="search-results" hidden></div>
            </div>

            <button type="button" class="icon-btn" id="theme-toggle" aria-label="Chuyển giao diện sáng / tối"
                title="Chuyển giao diện sáng / tối">
                <x-icon name="moon" class="icon-moon" />
                <x-icon name="sun" class="icon-sun" />
            </button>
        </div>
    </header>

    <div @class(['app-shell', 'no-sidebar' => !$sidebar])>
        <div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-head">
                <span>Khám phá</span>
                <button type="button" class="icon-btn only-mobile" id="sidebar-close" aria-label="Đóng menu">
                    <x-icon name="close" />
                </button>
            </div>
            <nav aria-label="Khám phá">
                <a href="{{ route('home') }}" @class(['sidebar-item', 'active' => $onHome && !$activeGenre && !$activeStatus])>
                    <x-icon name="book" />Danh sách truyện
                </a>
                @foreach (\App\Models\Manga::STATUSES as $key => $label)
                    <a href="{{ route('home', ['status' => $key]) }}" @class(['sidebar-item', 'active' => $activeStatus === $key])>
                        <x-icon :name="$statusIcons[$key]" />Truyện {{ mb_strtolower($label) }}
                    </a>
                @endforeach
                @if ($genres->isNotEmpty())
                    <div class="sidebar-group">Thể loại</div>
                    <div class="sidebar-sub">
                        @foreach ($genres as $genre)
                            <a href="{{ route('home', ['genre' => $genre->id]) }}"
                                @class(['sidebar-item', 'active' => $activeGenre === $genre->id])>{{ $genre->name }}</a>
                        @endforeach
                    </div>
                @endif
            </nav>
            @unless ($reader)
                <div class="effect-box">
                    <div class="effect-label"><x-icon name="sparkle" class="icon-sm" />Hiệu ứng nền</div>
                    <div class="effect-grid">
                        @foreach (['petals' => 'Cánh hoa', 'leaves' => 'Lá rơi', 'bubbles' => 'Bọt nước', 'snow' => 'Tuyết rơi', 'off' => 'Tắt'] as $key => $label)
                            <button type="button" class="effect-btn" data-effect="{{ $key }}"
                                aria-pressed="false">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            @endunless
        </aside>

        <main class="main-content">
            {{ $slot }}
            <footer class="site-footer">{{ $siteTitle }} © {{ date('Y') }}</footer>
        </main>
    </div>

    @stack('scripts')
    <script src="{{ $asset('js/site.js') }}"></script>
</body>

</html>
