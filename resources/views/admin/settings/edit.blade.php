@extends('admin.layout')

@section('title', 'Cài đặt')

@section('content')
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="card p-6 space-y-6 max-w-xl">
        @csrf
        <div>
            <label class="block font-medium mb-1" for="site_title">Tên trang web</label>
            <input type="text" name="site_title" id="site_title" value="{{ old('site_title', $setting->site_title ?? '') }}" class="w-full border rounded p-2" />
        </div>

        <div>
            <label class="block font-medium mb-1" for="logo">Logo</label>
            @if(isset($setting->logo))
                <img src="{{ asset('storage/'.$setting->logo) }}" alt="Logo hiện tại" class="h-16 mb-2">
                <label class="flex items-center gap-2 mb-3">
                    <input type="checkbox" name="remove_logo" value="1"> Xoá logo hiện tại, dùng hình vịt có sẵn
                </label>
            @endif
            @error('logo')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
            <input type="file" name="logo" id="logo" accept=".png,.jpg,.jpeg,.svg" />
        </div>

        <button type="submit" class="btn btn-primary">Lưu</button>
    </form>

    <section id="google-drive" class="card mt-10 max-w-xl p-6">
        <h2 class="text-xl font-bold mb-3">Google Drive</h2>
        @if ($drive->connected())
            <p class="mb-4">Đã kết nối. Ảnh tải lên được lưu vào thư mục riêng của web trong Drive, ai có link cũng xem được.</p>
            <form action="{{ route('admin.drive.disconnect') }}" method="POST" onsubmit="return confirm('Ngắt kết nối Google Drive?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-plain">Ngắt kết nối</button>
            </form>
        @elseif ($drive->configured())
            <p class="mb-4">Đã có khoá của Google, chỉ còn bước cho phép web lưu ảnh vào Drive của bạn.</p>
            <p class="mb-4 text-sm">Địa chỉ chuyển hướng phải khai báo bên Google: <code class="break-all bg-gray-100 px-1">{{ route('admin.drive.callback') }}</code></p>
            <a href="{{ route('admin.drive.connect') }}" class="btn btn-primary">Kết nối Google Drive</a>
        @else
            <p class="mb-3">Chưa kết nối, ảnh tải lên đang được lưu trên máy chủ web. Để lưu vào Drive:</p>
            <ol class="list-decimal pl-5 space-y-2 text-sm">
                <li>Vào <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener" class="text-blue-700 underline">Google Cloud Console</a>, chọn dự án và bật Google Drive API.</li>
                <li>Ở mục OAuth, đưa ứng dụng sang trạng thái “In production”. Nếu để “Testing”, kết nối sẽ hết hạn sau 7 ngày.</li>
                <li>Tạo OAuth Client loại “Web application”, thêm địa chỉ chuyển hướng: <code class="break-all bg-gray-100 px-1">{{ route('admin.drive.callback') }}</code></li>
                <li>Điền <code>GOOGLE_DRIVE_CLIENT_ID</code> và <code>GOOGLE_DRIVE_CLIENT_SECRET</code> vào file <code>.env</code>, rồi tải lại trang này và bấm kết nối.</li>
            </ol>
        @endif
    </section>
@endsection
