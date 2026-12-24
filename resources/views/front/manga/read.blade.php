@php
    $chapterName = 'Chương ' . $chapter->number . ($chapter->title ? ': ' . $chapter->title : '');
@endphp
<x-site-layout :title="$chapterName . ' - ' . $manga->title" reader>
    <x-slot:back>
        <a href="{{ route('manga.show', $manga) }}" class="icon-btn" aria-label="Quay về trang truyện"
            title="Quay về trang truyện"><x-icon name="left" /></a>
    </x-slot:back>

    <div class="read-progress" aria-hidden="true"><div id="read-progress"></div></div>

    <article class="reader" id="reader">
        <div class="reader-toolbar">
            @if ($chapter->content)
                <div class="tb-field">
                    <span class="tb-label">Cỡ chữ</span>
                    <button type="button" class="tb-btn" data-size-step="-1" aria-label="Giảm cỡ chữ">A-</button>
                    <button type="button" class="tb-btn" id="reader-size" title="Đặt lại cỡ chữ">18px</button>
                    <button type="button" class="tb-btn" data-size-step="1" aria-label="Tăng cỡ chữ">A+</button>
                </div>
                <div class="tb-field">
                    <label class="tb-label" for="reader-font">Font</label>
                    <select class="tb-select" id="reader-font">
                        <option value="'Be Vietnam Pro', sans-serif">Be Vietnam Pro</option>
                        <option value="'Nunito', sans-serif">Nunito</option>
                        <option value="'Lora', serif">Lora</option>
                    </select>
                </div>
            @endif
            <div class="tb-field">
                <span class="tb-label">Nền</span>
                <button type="button" class="tb-btn" data-reader-theme="light">Sáng</button>
                <button type="button" class="tb-btn" data-reader-theme="paper">Giấy</button>
                <button type="button" class="tb-btn" data-reader-theme="dark">Tối</button>
            </div>
            <button type="button" class="tb-btn" data-toc-open><x-icon name="list" class="icon-sm" />Mục lục</button>
        </div>

        <header class="reader-head">
            <a href="{{ route('manga.show', $manga) }}" class="reader-story">{{ $manga->title }}</a>
            <h1>{{ $chapterName }}</h1>
        </header>

        @if ($chapter->content)
            <div class="reader-text">{{ $chapter->content }}</div>
        @endif

        @if ($chapter->pages->isNotEmpty())
            <div class="reader-pages">
                @foreach ($chapter->pages as $page)
                    <img src="{{ $page->image_path }}" alt="Trang {{ $page->page_number }}"
                        @if ($loop->index > 1) loading="lazy" @endif>
                @endforeach
            </div>
        @elseif (!$chapter->content)
            <p class="reader-empty">Chương này chưa có nội dung.</p>
        @endif

        <nav class="reader-nav" aria-label="Chuyển chương">
            @if ($prev)
                <a href="{{ route('manga.read', [$manga, $prev]) }}" class="btn btn-outline" rel="prev">Chương trước</a>
            @else
                <span class="btn btn-outline is-disabled">Chương trước</span>
            @endif
            <button type="button" class="btn btn-soft" data-toc-open aria-label="Mục lục"><x-icon name="list" class="icon-sm" /></button>
            @if ($next)
                <a href="{{ route('manga.read', [$manga, $next]) }}" class="btn btn-primary" rel="next">Chương sau</a>
            @else
                <span class="btn btn-primary is-disabled">Chương sau</span>
            @endif
        </nav>
    </article>

    <div class="scroll-floats">
        <button type="button" id="scroll-top" aria-label="Lên đầu chương"><x-icon name="up" class="icon-sm" /></button>
        <button type="button" id="scroll-bottom" aria-label="Xuống cuối chương"><x-icon name="down" class="icon-sm" /></button>
    </div>

    <dialog class="drawer" id="toc" aria-label="Mục lục">
        <div class="drawer-head">
            Mục lục
            <button type="button" class="icon-btn" id="toc-close" aria-label="Đóng"><x-icon name="close" /></button>
        </div>
        <div class="drawer-body">
            @foreach ($chapters as $item)
                <a href="{{ route('manga.read', [$manga, $item]) }}" @class(['chapter-row', 'active' => $item->is($chapter)])>
                    <span>Chương {{ $item->number }}{{ $item->title ? ': ' . $item->title : '' }}</span>
                </a>
            @endforeach
        </div>
    </dialog>
</x-site-layout>
