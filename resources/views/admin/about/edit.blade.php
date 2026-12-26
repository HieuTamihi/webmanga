@extends('admin.layout')

@section('title', 'Trang giới thiệu')

@section('content')
<form action="{{ route('admin.about.update') }}" method="POST" class="card p-6 max-w-3xl" data-keep>
    @csrf
    @method('PUT')
    <label class="block font-semibold mb-1" for="about">Nội dung</label>
    <p class="mb-3 text-sm">Để một dòng trống giữa hai đoạn. Xoá hết rồi lưu thì quay về đoạn giới thiệu có sẵn.</p>
    <textarea name="about" id="about" rows="14" maxlength="10000">{{ old('about', $about) }}</textarea>
    @error('about')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
    <div class="flex flex-wrap gap-2 mt-4">
        <button type="submit" class="btn btn-primary">Lưu</button>
        <a href="{{ route('about') }}" target="_blank" class="btn btn-plain">Xem trang giới thiệu</a>
    </div>
</form>
@endsection
