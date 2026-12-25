@extends('admin.layout')

@section('title', 'Trang chủ')

@section('content')
    <div class="hello">
        <img src="{{ asset('stickers/chao.svg') }}" alt="">
        <div>
            <h2 class="text-2xl font-bold">Chào {{ auth()->user()->name }}</h2>
            <a href="{{ route('admin.mangas.create') }}" class="btn btn-primary mt-3">Thêm truyện</a>
        </div>
    </div>
    <div class="stats">
        <a href="{{ route('admin.mangas.index') }}" class="stat stat-1"><b>{{ number_format(\App\Models\Manga::count(), 0, ',', '.') }}</b>truyện</a>
        <a href="{{ route('admin.genres.index') }}" class="stat stat-2"><b>{{ number_format(\App\Models\Genre::count(), 0, ',', '.') }}</b>thể loại</a>
        <div class="stat stat-3"><b>{{ number_format(\App\Models\Manga::sum('views'), 0, ',', '.') }}</b>lượt đọc</div>
        <a href="{{ route('admin.comments.index') }}" class="stat stat-4"><b>{{ number_format(\App\Models\Comment::count(), 0, ',', '.') }}</b>bình luận</a>
    </div>
@endsection
