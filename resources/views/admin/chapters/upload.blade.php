@extends('admin.layout')

@section('title', 'Tải chương từ thư mục')

@section('content')
<div class="card max-w-5xl mx-auto p-6" id="uploader" data-start-url="{{ route('admin.upload.start', $manga) }}"
    data-token="{{ csrf_token() }}" data-existing="{{ $existing->toJson() }}">
    <h2 class="text-2xl font-bold mb-4">Tải chương cho truyện: {{ $manga->title }}</h2>

    @if ($toDrive)
        <p class="note note-ok">Ảnh sẽ được lưu vào Google Drive đã kết nối.</p>
    @else
        <p class="note note-warn">Chưa kết nối Google Drive nên ảnh sẽ lưu trên máy chủ web.
            <a href="{{ route('admin.settings.edit') }}#google-drive" class="underline">Kết nối Google Drive</a></p>
        @unless (file_exists(public_path('storage')))
            <p class="note note-error">Ảnh lưu trên máy chủ sẽ chưa hiện được. Hãy chạy một lần lệnh <code>php artisan storage:link</code>.</p>
        @endunless
    @endif

    <p class="mb-2">Chọn thư mục của truyện, bên trong mỗi chương là một thư mục có số chương. Ảnh được xếp theo số trong tên file.</p>
    <pre class="mb-4 p-3 bg-gray-50 rounded text-sm">Tên truyện/
  Chương 1/   01.jpg  02.jpg  03.jpg
  Chương 2/   01.jpg  02.jpg</pre>
    <input type="file" id="folder" webkitdirectory multiple class="mb-4 block w-full border rounded p-2" aria-label="Chọn thư mục ảnh">
    <p id="note" class="mb-4 text-gray-700" role="status"></p>

    <div id="review" hidden>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th>Thư mục</th>
                        <th>Số chương</th>
                        <th>Tiêu đề (tuỳ chọn)</th>
                        <th>Ảnh</th>
                        <th>Tình trạng</th>
                    </tr>
                </thead>
                <tbody id="rows"></tbody>
            </table>
        </div>
        <progress id="progress" class="w-full mt-4" value="0" max="1" hidden></progress>
        <button type="button" id="upload" class="btn btn-primary mt-4">Tải lên</button>
    </div>
    <a href="{{ route('admin.mangas.edit', $manga) }}" class="inline-block mt-4 text-blue-700 underline">Về trang sửa truyện</a>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/chapter-upload.js') }}?v={{ filemtime(public_path('js/chapter-upload.js')) }}"></script>
@endpush
