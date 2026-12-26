@extends('admin.layout')

@section('title', 'Thể loại')

@section('content')
    <h2 class="text-2xl font-bold mb-6">Sửa thể loại</h2>

    <form action="{{ route('admin.genres.update', $genre) }}" method="POST" class="card p-6 w-full max-w-lg" data-keep>
        @csrf
        @method('PUT')
        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Tên thể loại</label>
            <input type="text" name="name" id="name" value="{{ old('name', $genre->name) }}" required
                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('name')
                <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('admin.genres.index') }}" class="btn btn-plain">Quay lại</a>
            <button type="submit" class="btn btn-primary">Cập nhật</button>
        </div>
    </form>
@endsection
