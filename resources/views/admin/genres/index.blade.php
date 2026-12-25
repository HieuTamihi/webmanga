@extends('admin.layout')

@section('title', 'Thể loại')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">Thể loại</h2>
        <a href="{{ route('admin.genres.create') }}" class="btn btn-primary">Thêm thể loại</a>
    </div>

    @if($genres->count())
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tên thể loại</th>
                        <th class="text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($genres as $genre)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $loop->iteration + ($genres->currentPage()-1)*$genres->perPage() }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $genre->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="{{ route('admin.genres.edit', $genre) }}" class="btn btn-sm btn-edit">Sửa</a>
                                <form action="{{ route('admin.genres.destroy', $genre) }}" method="POST" class="inline" onsubmit="return confirm('Xoá thể loại này?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $genres->links() }}
        </div>
    @else
        <p>Chưa có thể loại nào.</p>
    @endif
@endsection
