@extends('admin.layout')

@section('title', 'Cài đặt')

@section('content')
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="card p-6 space-y-6 max-w-xl" data-keep>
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

    <section id="google-drive" class="card mt-10 max-w-3xl p-6">
        <h2 class="text-xl font-bold mb-3">Google Drive</h2>
        @php($viaScript = $script->connected())
        @if ($viaScript || $drive->connected())
            <p class="mb-4">Đã kết nối{{ $viaScript ? ' qua Apps Script' : '' }}. Ảnh tải lên được lưu vào thư mục riêng của web trong Drive, ai có link cũng xem được.</p>
            <form action="{{ route('admin.drive.disconnect') }}" method="POST" onsubmit="return confirm('Ngắt kết nối Google Drive?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-plain">Ngắt kết nối</button>
            </form>
        @else
            <p>Chưa kết nối. Ảnh tải lên đang được lưu trên máy chủ web, vẫn dùng được bình thường.</p>
        @endif

        @unless ($viaScript)
            <h3 class="text-lg font-bold mt-8 mb-2">{{ $drive->connected() ? 'Đổi sang Apps Script' : 'Kết nối bằng Apps Script' }}</h3>
            <p class="mb-3">Chỉ làm một lần, không phải xuất bản hay xác minh ứng dụng. Người đăng truyện không cần tài khoản Google.</p>
            <ol class="list-decimal pl-5 space-y-3">
                <li>
                    <button type="button" class="btn btn-edit btn-sm" id="copy-script">Sao chép mã</button>
                    <span id="copied" role="status"></span>
                    <details class="mt-2"><summary class="cursor-pointer text-sm">Xem mã</summary>
                        <textarea id="script-code" rows="10" readonly class="mt-2 font-mono text-xs" aria-label="Mã Apps Script">{{ $script->code() }}</textarea>
                    </details>
                </li>
                <li>Mở <a href="https://script.new" target="_blank" rel="noopener" class="text-blue-700 underline">script.new</a> bằng tài khoản Google sẽ chứa ảnh, xoá hết mã có sẵn, dán mã vừa chép rồi bấm lưu.</li>
                <li>Bấm <b>Triển khai → Tuỳ chọn triển khai mới</b>, bấm bánh răng và chọn <b>Ứng dụng web</b>. Chọn <b>Thực thi dưới dạng: Tôi</b> và <b>Người có quyền truy cập: Bất kỳ ai</b>, rồi bấm <b>Triển khai</b>.</li>
                <li>Google hỏi quyền thì chọn tài khoản của bạn. Nếu báo ứng dụng chưa xác minh, bấm <b>Nâng cao</b> rồi đi tiếp, vì đây là mã của chính bạn.</li>
                <li>Chép <b>URL ứng dụng web</b> (kết thúc bằng <code>/exec</code>) và dán vào đây:</li>
            </ol>
            <form action="{{ route('admin.drive.script') }}" method="POST" class="mt-4" data-keep>
                @csrf
                @method('PUT')
                <div class="mb-4">
                    <input type="url" name="script_url" value="{{ old('script_url') }}" placeholder="https://script.google.com/macros/s/.../exec" aria-label="URL ứng dụng web" required>
                    @error('script_url')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-primary">Kết nối</button>
            </form>

            @unless ($drive->connected())
                <details class="mt-8">
                    <summary class="cursor-pointer font-semibold">Cách khác: dùng ứng dụng OAuth của Google Cloud</summary>
                    @if ($drive->configured())
                        <p class="my-3 text-sm">Địa chỉ chuyển hướng phải khai báo bên Google: <code class="break-all bg-gray-100 px-1">{{ route('admin.drive.callback') }}</code>. Nếu ứng dụng còn ở trạng thái “Testing”, kết nối hết hạn sau 7 ngày.</p>
                        <a href="{{ route('admin.drive.connect') }}" class="btn btn-plain">Kết nối bằng OAuth</a>
                    @else
                        <ol class="list-decimal pl-5 mt-3 space-y-2 text-sm">
                            <li>Vào <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener" class="text-blue-700 underline">Google Cloud Console</a>, chọn dự án và bật Google Drive API.</li>
                            <li>Ở mục OAuth, đưa ứng dụng sang trạng thái “In production”. Nếu để “Testing”, kết nối sẽ hết hạn sau 7 ngày.</li>
                            <li>Tạo OAuth Client loại “Web application”, thêm địa chỉ chuyển hướng: <code class="break-all bg-gray-100 px-1">{{ route('admin.drive.callback') }}</code></li>
                            <li>Điền <code>GOOGLE_DRIVE_CLIENT_ID</code> và <code>GOOGLE_DRIVE_CLIENT_SECRET</code> vào file <code>.env</code>, rồi tải lại trang này.</li>
                        </ol>
                    @endif
                </details>
            @endunless
        @endunless
    </section>
@endsection

@push('scripts')
    <script>
        document.getElementById('copy-script')?.addEventListener('click', async () => {
            const code = document.getElementById('script-code');
            const done = document.getElementById('copied');
            try {
                await navigator.clipboard.writeText(code.value);
                done.textContent = 'Đã sao chép.';
            } catch {
                // Trang http thường không được dùng bộ nhớ tạm: mở mã ra và bôi đen sẵn
                code.closest('details').open = true;
                code.select();
                done.textContent = document.execCommand('copy') ? 'Đã sao chép.' : 'Bấm Ctrl+C để chép đoạn đang bôi đen.';
            }
        });
    </script>
@endpush
