@extends('admin.layout')

@section('content')
    <div class="card max-w-6xl mx-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Danh sách truyện</h1>

        <div class="mb-4 text-right">
            <a href="{{ route('admin.mangas.create') }}" class="btn btn-primary">Thêm truyện</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Ảnh bìa</th>
                        <th>Tiêu đề</th>
                        <th>Tác giả</th>
                        <th>Thể loại</th>
                        <th>Trạng thái</th>
                        <th>Lượt đọc</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                @php use Illuminate\Support\Str; @endphp
            <tbody>
                    @forelse($mangas as $manga)
                        <tr>
                            <td>{{ $manga->id }}</td>
                            <td>
                                <img src="{{ $manga->cover }}" alt="cover" class="h-16 w-12 object-cover">
                            </td>
                            <td>{{ $manga->title }}</td>
                            <td>{{ $manga->author }}</td>
                            <td>
                                {{ $manga->genres->pluck('name')->join(', ') }}
                            </td>
                            <td class="p-2 border whitespace-nowrap"><span class="chip chip-{{ $manga->status }}">{{ $manga->status_label }}</span></td>
                            <td class="p-2 border text-right">{{ number_format($manga->views, 0, ',', '.') }}</td>
                            <td class="p-2 border space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.mangas.edit', $manga) }}"
                                    class="btn btn-edit btn-sm">Sửa</a>
                                <form action="{{ route('admin.mangas.destroy', $manga) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-4 text-center">Chưa có truyện nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $mangas->links() }}
        </div>
    </div>
@endsection
