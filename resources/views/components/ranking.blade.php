@props(['rankings'])
@php
    $periods = ['day' => 'Hôm nay', 'month' => 'Tháng này', 'year' => 'Năm nay'];
    // Mở sẵn kỳ ngắn nhất đã có lượt đọc
    $open = collect($periods)->keys()->first(fn ($key) => $rankings[$key]->isNotEmpty()) ?? 'day';
@endphp
<section class="ranking" id="xep-hang">
    <div class="section-head">
        <h2>Đọc nhiều nhất</h2>
        <div class="tabs" role="tablist" aria-label="Khoảng thời gian">
            @foreach ($periods as $key => $label)
                <button type="button" role="tab" id="rank-tab-{{ $key }}" aria-controls="rank-{{ $key }}"
                    aria-selected="{{ $key === $open ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    @foreach ($periods as $key => $label)
        <div class="rank-panel" id="rank-{{ $key }}" role="tabpanel" aria-labelledby="rank-tab-{{ $key }}" @if ($key !== $open) hidden @endif>
            @forelse ($rankings[$key] as $manga)
                @if ($loop->first)
                    <a href="{{ route('manga.show', $manga) }}" class="rank-top">
                        <x-manga-cover :manga="$manga" />
                        <span class="rank-medal">1</span>
                        <span class="slide-info">
                            <strong class="slide-title">{{ $manga->title }}</strong>
                            <span class="slide-meta">{{ number_format($manga->period_views, 0, ',', '.') }} lượt đọc</span>
                        </span>
                    </a>
                    <ol class="rank-list" start="2">
                @else
                    <li>
                        <a href="{{ route('manga.show', $manga) }}" class="rank-row">
                            <span @class(['rank-number', "rank-{$loop->iteration}" => $loop->iteration < 4])>{{ $loop->iteration }}</span>
                            <span class="rank-cover"><x-manga-cover :manga="$manga" /></span>
                            <span class="rank-text">
                                <strong class="story-title">{{ $manga->title }}</strong>
                                <small>{{ number_format($manga->period_views, 0, ',', '.') }} lượt đọc</small>
                            </span>
                        </a>
                    </li>
                @endif
                @if ($loop->last)
                    </ol>
                @endif
            @empty
                <div class="empty-state"><x-duck name="ngu" /> {{ $label }} chưa có lượt đọc nào.</div>
            @endforelse
        </div>
    @endforeach
</section>
