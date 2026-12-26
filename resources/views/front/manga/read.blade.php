@php
    $chapterName = 'Chương ' . $chapter->number . ($chapter->title ? ': ' . $chapter->title : '');
@endphp
<x-site-layout :title="$chapterName . ' - ' . $manga->title" reader>
    <div class="reader-bar">
        <div class="container">
            <a href="{{ route('manga.show', $manga) }}" class="reader-back" aria-label="Về trang truyện {{ $manga->title }}">
                <x-icon name="left" /><span>{{ $manga->title }}</span>
            </a>

            <div class="reader-step">
                @if ($prev)
                    <a href="{{ route('manga.read', [$manga, $prev]) }}" class="bar-btn" aria-label="Chương trước" title="Chương trước"><x-icon name="left" /></a>
                @else
                    <span class="bar-btn is-disabled"><x-icon name="left" /></span>
                @endif
                <button type="button" class="bar-btn" id="toc-open" title="Mở mục lục">Chương {{ $chapter->number }} <x-icon name="down" class="icon-sm" /></button>
                @if ($next)
                    <a href="{{ route('manga.read', [$manga, $next]) }}" class="bar-btn" aria-label="Chương sau" title="Chương sau"><x-icon name="right" /></a>
                @else
                    <span class="bar-btn is-disabled"><x-icon name="right" /></span>
                @endif
            </div>

            <details class="reader-settings" id="reader-settings">
                <summary class="bar-btn" aria-label="Cài đặt đọc" title="Cài đặt đọc">Aa</summary>
                <div class="popover settings-panel">
                    <div>
                        <span class="setting-label">Màu nền</span>
                        <div class="segmented">
                            <button type="button" data-reader-theme="light">Sáng</button>
                            <button type="button" data-reader-theme="paper">Giấy</button>
                            <button type="button" data-reader-theme="dark">Tối</button>
                        </div>
                    </div>
                    @if ($chapter->content)
                        <div>
                            <span class="setting-label">Cỡ chữ</span>
                            <div class="segmented">
                                <button type="button" data-size-step="-1" aria-label="Giảm cỡ chữ">A-</button>
                                <button type="button" id="reader-size" title="Đặt lại cỡ chữ">18px</button>
                                <button type="button" data-size-step="1" aria-label="Tăng cỡ chữ">A+</button>
                            </div>
                        </div>
                        <div>
                            <label class="setting-label" for="reader-font">Font chữ</label>
                            <select class="select" id="reader-font">
                                <option value="'Be Vietnam Pro', sans-serif">Be Vietnam Pro</option>
                                <option value="Georgia, 'Times New Roman', serif">Georgia (có chân)</option>
                                <option value="system-ui, sans-serif">Font của máy</option>
                            </select>
                        </div>
                    @endif
                </div>
            </details>
        </div>
        <div class="read-progress" id="read-progress" aria-hidden="true"></div>
    </div>

    <article id="reader" data-manga="{{ $manga->id }}">
        <div class="reader">
            <h1 class="reader-title">{{ $chapterName }}</h1>
            @if ($chapter->content)
                <div class="reader-text">{{ $chapter->content }}</div>
            @elseif ($chapter->pages->isEmpty())
                <p class="empty-state">Chương này chưa có nội dung.</p>
            @endif
        </div>

        @if ($chapter->pages->isNotEmpty())
            <div class="reader-pages">
                @foreach ($chapter->pages as $page)
                    <img src="{{ $page->url }}" alt="Trang {{ $page->page_number }}"
                        @if ($loop->index > 1) loading="lazy" @endif>
                @endforeach
            </div>
        @endif
    </article>

    <nav class="reader-nav" aria-label="Chuyển chương">
        @if ($prev)
            <a href="{{ route('manga.read', [$manga, $prev]) }}" class="nav-card" rel="prev">
                <small>Chương trước</small><strong>{{ $prev->title ?: 'Chương ' . $prev->number }}</strong>
            </a>
        @endif
        @if ($next)
            <a href="{{ route('manga.read', [$manga, $next]) }}" class="nav-card next" rel="next">
                <small>Chương sau</small><strong>{{ $next->title ?: 'Chương ' . $next->number }}</strong>
            </a>
        @endif
    </nav>

    <x-comments :manga="$manga" :chapter="$chapter" :comments="$comments" />

    <button type="button" class="to-top" id="to-top" aria-label="Lên đầu chương" title="Lên đầu chương" hidden><x-icon name="up" /></button>

    <dialog class="drawer" id="toc" aria-label="Mục lục">
        <div class="drawer-head">
            Mục lục
            <button type="button" class="bar-btn" id="toc-close" aria-label="Đóng"><x-icon name="close" /></button>
        </div>
        <div class="drawer-body">
            @foreach ($chapters as $item)
                <a href="{{ route('manga.read', [$manga, $item]) }}" @class(['chapter-row', 'active' => $item->is($chapter)])>
                    <b>Chương {{ $item->number }}</b><span>{{ $item->title }}</span>
                </a>
            @endforeach
        </div>
    </dialog>
</x-site-layout>
