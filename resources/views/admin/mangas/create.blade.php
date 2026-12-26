@extends('admin.layout')

@section('content')
<div class="card max-w-4xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-6">Thêm truyện mới</h1>
    <form action="{{ route('admin.mangas.store') }}" method="POST" enctype="multipart/form-data" data-keep>
        @csrf
        <div class="mb-4">
            <label class="block font-semibold mb-1">Tiêu đề</label>
            <input type="text" name="title" class="w-full border rounded p-2" value="{{ old('title') }}" required>
            @error('title')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        @include('admin.mangas._author-status', ['manga' => null])
        <div class="mb-4">
            <label class="block font-semibold mb-1">Mô tả</label>
            <textarea name="description" class="w-full border rounded p-2" rows="4">{{ old('description') }}</textarea>
            @error('description')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1" for="cover_file">Ảnh bìa</label>
            <input type="file" id="cover_file" name="cover_file" accept="image/*" class="mb-2 block w-full border rounded p-2">
            @error('cover_file')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
            <label class="block mb-1">Hoặc dán link ảnh</label>
            <input type="url" name="cover_url" class="w-full border rounded p-2" placeholder="https://drive.google.com/..." value="{{ old('cover_url') }}">
            @error('cover_url')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1">Thể loại</label>
            <div class="grid grid-cols-2 gap-2">
                @foreach($genres as $genre)
                    <label class="flex items-center space-x-2">
                        <input type="checkbox" name="genres[]" value="{{ $genre->id }}" @checked(in_array($genre->id, old('genres', [])))>
                        <span>{{ $genre->name }}</span>
                    </label>
                @endforeach
            </div>
            @error('genres')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <hr class="my-6">
        <h2 class="text-xl font-bold mb-2">Chương đầu (tuỳ chọn)</h2>
        <p class="mb-4">Để trống số chương nếu muốn tải cả thư mục ảnh. Lưu truyện xong sẽ sang trang chọn thư mục.</p>
        <div class="mb-4">
            <label class="block font-semibold mb-1">Số chương</label>
            <input type="number" name="chapter_number" class="w-full border rounded p-2" value="{{ old('chapter_number') }}" min="1">
            @error('chapter_number')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1">Tiêu đề chương (tuỳ chọn)</label>
            <input type="text" name="chapter_title" class="w-full border rounded p-2" value="{{ old('chapter_title') }}">
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1">Nội dung chữ (tuỳ chọn)</label>
            <textarea name="chapter_content" class="w-full border rounded p-2" rows="3">{{ old('chapter_content') }}</textarea>
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1">Hoặc dán URL ảnh (mỗi dòng 1 URL, theo thứ tự trang)</label>
            <textarea name="page_urls" rows="6" class="w-full border rounded p-2" placeholder="https://drive.google.com/uc?id=...">{{ old('page_urls') }}</textarea>
            @error('page_urls')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Lưu truyện</button>
    </form>
</div>
@endsection
