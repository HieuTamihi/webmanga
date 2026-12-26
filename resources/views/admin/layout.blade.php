@php
    $setting = \App\Models\Setting::first();
    $siteTitle = $setting->site_title ?? 'Admin';
    $menu = [
        ['Trang chủ', 'admin.dashboard', 'admin.dashboard', '<path d="M3 11 12 4l9 7v9h-6v-6H9v6H3z"/>'],
        ['Truyện', 'admin.mangas.index', ['admin.mangas.*', 'admin.chapters.*', 'admin.upload.*'], '<path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/>'],
        ['Thể loại', 'admin.genres.index', 'admin.genres.*', '<path d="M3 12V3h9l9 9-9 9zM8 8h.01"/>'],
        ['Bình luận', 'admin.comments.index', 'admin.comments.*', '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/>'],
        ['Thông báo', 'admin.announcements.index', 'admin.announcements.*', '<path d="M18 9a6 6 0 0 0-12 0c0 6-2.500 7-2.500 8h17c0-1-2.500-2-2.500-8zM10 20.500a2.200 2.200 0 0 0 4 0"/>'],
        ['Trang giới thiệu', 'admin.about.edit', 'admin.about.*', '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'],
        ['Chính sách bảo mật', 'admin.privacy.edit', 'admin.privacy.*', '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>'],
        ['Cài đặt', 'admin.settings.edit', 'admin.settings.*', '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>'],
    ];
    $badges = ['admin.comments.index' => auth()->user()->newCommentsCount()];
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteTitle }} - Quản trị</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@600;700&display=swap">
    <script src="https://cdn.tailwindcss.com"></script>
    @vite('resources/css/app.css')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="admin">
    <aside class="side">
        <div class="side-brand">
            <img src="{{ $setting?->logo ? asset('storage/' . $setting->logo) : asset('logo-vit.svg') }}" alt="">
            <span>{{ $siteTitle }}</span>
        </div>
        <nav aria-label="Quản trị">
            @foreach ($menu as [$label, $route, $active, $icon])
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($active)])>
                    <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg>{{ $label }}
                    @if ($badges[$route] ?? 0)
                        <span class="menu-badge" title="Bình luận mới">{{ min($badges[$route], 99) }}</span>
                    @endif
                </a>
            @endforeach
            <a href="{{ route('home') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg>Xem trang web</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <h1>@yield('title', 'Truyện')</h1>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <span class="who">{{ auth()->user()->name }}</span>
                <button type="submit">Đăng xuất</button>
            </form>
        </header>
        <main class="content">
            @if (session('success'))
                <div class="note note-ok" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="note note-error" role="alert">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
    <script src="{{ asset('js/admin-form.js') }}?v={{ filemtime(public_path('js/admin-form.js')) }}"></script>
    @stack('scripts')
</body>
</html>
