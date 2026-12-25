@php($siteTitle = \App\Models\Setting::first()?->site_title ?: 'MangaVerse')
<x-site-layout title="Giới thiệu">
    <section class="about-hero">
        <div class="container">
            <div>
                <h1>{{ $siteTitle }}</h1>
                <dl class="stats">
                    @foreach ($stats as $label => $value)
                        <div><dd>{{ number_format($value, 0, ',', '.') }}</dd><dt>{{ $label }}</dt></div>
                    @endforeach
                </dl>
            </div>
            <x-duck name="chao" class="about-duck" />
        </div>
    </section>
    <div class="container about-body">
        <div class="synopsis">{{ $about }}</div>
        <a href="{{ route('home') }}#stories" class="btn btn-primary">Xem danh sách truyện</a>
    </div>
</x-site-layout>
