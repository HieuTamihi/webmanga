@extends('admin.layout')

@section('content')
<div class="card max-w-4xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-6">Chỉnh sửa truyện</h1>
    <form action="{{ route('admin.mangas.update', $manga) }}" method="POST" enctype="multipart/form-data" data-keep>
        @csrf
        @method('PUT')
        <div class="mb-4">
            <label class="block font-semibold mb-1">Tiêu đề</label>
            <input type="text" name="title" class="w-full border rounded p-2" value="{{ old('title', $manga->title) }}" required>
            @error('title')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        @include('admin.mangas._author-status')
        <div class="mb-4">
            <label class="block font-semibold mb-1">Mô tả</label>
            <textarea name="description" class="w-full border rounded p-2" rows="4">{{ old('description', $manga->description) }}</textarea>
            @error('description')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1" for="cover_file">Ảnh bìa</label>
            @if ($manga->cover)
                <img src="{{ $manga->cover }}" alt="Bìa hiện tại" class="h-32 mb-2 rounded">
            @endif
            <input type="file" id="cover_file" name="cover_file" accept="image/*" class="mb-2 block w-full border rounded p-2">
            @error('cover_file')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
            <label class="block mb-1">Hoặc dán link ảnh mới (để trống cả hai thì giữ bìa hiện tại)</label>
            <input type="url" name="cover_url" class="w-full border rounded p-2" value="{{ old('cover_url') }}">
            @error('cover_url')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="block font-semibold mb-1">Thể loại</label>
            <div class="grid grid-cols-2 gap-2">
                @foreach($genres as $genre)
                    <label class="flex items-center space-x-2">
                        <input type="checkbox" name="genres[]" value="{{ $genre->id }}" @checked(in_array($genre->id, old() ? old('genres', []) : $manga->genres->pluck('id')->all()))>
                        <span>{{ $genre->name }}</span>
                    </label>
                @endforeach
            </div>
            @error('genres')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Cập nhật</button>
        <a href="{{ route('admin.mangas.index') }}" class="btn btn-plain ml-2">Hủy</a>
    </form>
</div>

<div class="card max-w-4xl mx-auto p-6 mt-8">
    <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold">Danh sách chương</h2>
            <div class="space-x-2">
                <a href="{{ route('admin.upload.create', $manga) }}" class="btn btn-primary btn-sm">Tải chương từ thư mục</a>
                <a href="{{ route('admin.chapters.create', $manga) }}" class="btn btn-plain btn-sm">Thêm bằng link</a>
            </div>
        </div>
    <table class="w-full text-left border-collapse">
        <thead>
            <tr>
                <th>#</th>
                <th>Tiêu đề</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            @forelse($manga->chapters->sortBy('number') as $chapter)
                <tr>
                    <td>{{ $chapter->number }}</td>
                    <td>{{ $chapter->title }}</td>
                    <td class="p-2 border space-x-2">
                        <a href="{{ route('admin.chapters.edit', [$manga, $chapter]) }}" class="btn btn-edit btn-sm">Sửa</a>
                        <form action="{{ route('admin.chapters.destroy', [$manga, $chapter]) }}" method="POST" class="inline" onsubmit="return confirm('Xoá chương này?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Xoá</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="p-4 text-center">Chưa có chương.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
