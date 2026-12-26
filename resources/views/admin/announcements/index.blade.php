@extends('admin.layout')

@section('title', 'Thông báo')

@section('content')
<form action="{{ route('admin.announcements.store') }}" method="POST" class="card p-6 max-w-3xl" data-keep>
    @csrf
    <h2 class="text-xl font-bold mb-1">Gửi thông báo cho người đọc</h2>
    <p class="mb-4 text-sm">Tin hiện ở chuông trên đầu trang trong 30 ngày. Chương mới thì web tự báo cho người theo dõi truyện, không cần viết ở đây.</p>
    <div class="mb-4">
        <label class="block font-semibold mb-1" for="body">Nội dung</label>
        <textarea name="body" id="body" rows="3" maxlength="300" required placeholder="Ví dụ: Tuần này nhóm nghỉ, thứ Hai ra chương tiếp nhé.">{{ old('body') }}</textarea>
        @error('body')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
    </div>
    <div class="mb-4">
        <label class="block font-semibold mb-1" for="link">Link mở khi bấm vào (tuỳ chọn)</label>
        <input type="url" name="link" id="link" maxlength="500" value="{{ old('link') }}">
        @error('link')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="btn btn-primary">Gửi thông báo</button>
</form>

<div class="card p-6 mt-8 max-w-3xl">
    <h2 class="text-xl font-bold mb-3">Đã gửi</h2>
    @forelse ($announcements as $item)
        <div class="flex items-start gap-4 border-t py-3">
            <div class="flex-1 min-w-0">
                <p class="whitespace-pre-line break-words">{{ $item->body }}</p>
                <p class="text-sm">{{ $item->created_at->locale('vi')->diffForHumans() }}
                    @if ($item->link)
                        <a href="{{ $item->link }}" class="text-blue-700 underline break-all ml-2">{{ $item->link }}</a>
                    @endif
                </p>
            </div>
            <form action="{{ route('admin.announcements.destroy', $item) }}" method="POST" onsubmit="return confirm('Xoá thông báo này?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Xoá</button>
            </form>
        </div>
    @empty
        <p>Chưa gửi thông báo nào.</p>
    @endforelse
    <div class="mt-4">{{ $announcements->links() }}</div>
</div>
@endsection
