@extends('admin.layout')

@section('title', 'Chính sách bảo mật')

@section('content')
<form action="{{ route('admin.privacy.update') }}" method="POST" class="card p-6 max-w-3xl" data-keep>
    @csrf
    @method('PUT')
    <label class="block font-semibold mb-1" for="privacy">Nội dung</label>
    <p class="mb-3 text-sm">Để một dòng trống giữa hai đoạn. Xoá hết rồi lưu thì quay về nội dung có sẵn.</p>
    <textarea name="privacy" id="privacy" rows="22" maxlength="15000">{{ old('privacy', $privacy) }}</textarea>
    @error('privacy')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
    <div class="flex flex-wrap gap-2 mt-4">
        <button type="submit" class="btn btn-primary">Lưu</button>
        <a href="{{ route('privacy') }}" target="_blank" class="btn btn-plain">Xem trang chính sách</a>
    </div>
</form>
@endsection
