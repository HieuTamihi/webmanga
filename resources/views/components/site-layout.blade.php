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
                    <x-icon name="book" />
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

            <div class="header-actions">
                @if ($genres->isNotEmpty())
                    <div class="dropdown">
                        <button type="button" class="header-btn" id="genre-toggle" aria-controls="genre-panel"
                            aria-expanded="false">Thể loại <x-icon name="down" class="icon-sm" /></button>
                        <nav class="popover genre-panel" id="genre-panel" aria-label="Thể loại" hidden>
                            @foreach ($genres as $genre)
                                <a href="{{ route('home', ['genre' => $genre->id]) }}"
                                    @class(['active' => $activeGenre === $genre->id])>{{ $genre->name }}</a>
                            @endforeach
                        </nav>
                    </div>
                @endif
                @unless ($reader)
                    <button type="button" class="header-btn" id="theme-toggle" aria-label="Chuyển giao diện sáng / tối"
                        title="Chuyển giao diện sáng / tối">
                        <x-icon name="moon" class="icon-moon" />
                        <x-icon name="sun" class="icon-sun" />
                    </button>
                @endunless
            </div>
        </div>
    </header>

    <main>{{ $slot }}</main>

    <footer class="site-footer">
        <div class="container">
            <span>{{ $siteTitle }} © {{ date('Y') }}</span>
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
