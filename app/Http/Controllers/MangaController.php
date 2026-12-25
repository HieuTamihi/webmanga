<?php

namespace App\Http\Controllers;

use App\Models\Manga;
use App\Models\Genre;
use App\Models\Chapter;
use App\Models\Page;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Services\GoogleDrive;
use App\Services\ImageStore;

class MangaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Danh sách truyện kèm thể loại, phân trang
        $mangas = Manga::with('genres')->latest()->paginate(15);
        return view('admin.mangas.index', compact('mangas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $genres = Genre::all();
        return view('admin.mangas.create', compact('genres'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, ImageStore $images)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(array_keys(Manga::STATUSES))],
            'description' => 'nullable|string',
            'cover_url' => 'nullable|required_without:cover_file|url',
            'cover_file' => ['nullable', ...ImageStore::RULES],
            'genres' => 'required|array',
            'genres.*' => 'exists:genres,id',
            'chapter_number' => 'nullable|integer|min:1',
            'chapter_title' => 'nullable|string|max:255',
            'chapter_content' => 'nullable|string',
            'page_urls' => 'nullable|string',
        ]);

        // Tạo manga
        $manga = Manga::create([
            'title'       => $request->title,
            'author'      => $request->author,
            'status'      => $request->status,
            'description' => $request->description,
            'cover'       => $request->filled('cover_url') ? $this->convertDriveLink($request->cover_url) : null,
        ]);
        $manga->genres()->sync($request->genres);
        $coverError = $this->uploadCover($request, $manga, $images);

        // Chưa có chương đầu thì sang luôn trang tải thư mục ảnh
        if (!$request->filled('chapter_number')) {
            return redirect()->route('admin.upload.create', $manga)
                ->with($coverError ? 'error' : 'success', $coverError ?? 'Đã thêm truyện. Giờ chọn thư mục ảnh để tải chương lên.');
        }

        // Tạo chapter đầu tiên
        $chapter = Chapter::create([
            'manga_id' => $manga->id,
            'title'    => $request->chapter_title,
            'number'   => $request->chapter_number,
            'content'  => $request->chapter_content,
        ]);

        // Tạo pages từ danh sách URL nếu có
        if ($request->filled('page_urls')) {
            $urls = array_filter(array_map('trim', preg_split('/\r?\n/', $request->page_urls)));
            $index = 1;
            foreach ($urls as $url) {
                Page::create([
                    'chapter_id'  => $chapter->id,
                    'image_path'  => $this->convertDriveLink($url),
                    'page_number' => $index++,
                ]);
            }
        }

        return redirect()->route('admin.mangas.index')
            ->with($coverError ? 'error' : 'success', $coverError ?? 'Thêm truyện thành công');
    }

    /**
     * Display the specified resource.
     */
    public function show(Manga $manga)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Manga $manga)
    {
        $genres = Genre::all();
        $manga->load('genres');
        return view('admin.mangas.edit', compact('manga', 'genres'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Manga $manga, ImageStore $images)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(array_keys(Manga::STATUSES))],
            'description' => 'nullable|string',
            'cover_url' => 'nullable|url',
            'cover_file' => ['nullable', ...ImageStore::RULES],
            'genres' => 'required|array',
            'genres.*' => 'exists:genres,id',
        ]);

        $manga->update([
            // Để trống cả link lẫn file thì giữ bìa đang có
            'cover'       => $request->filled('cover_url') ? $this->convertDriveLink($request->cover_url) : $manga->getRawOriginal('cover'),
            'title'       => $request->title,
            'author'      => $request->author,
            'status'      => $request->status,
            'description' => $request->description,
        ]);

        $manga->genres()->sync($request->genres);

        $coverError = $this->uploadCover($request, $manga, $images);

        return redirect()->route('admin.mangas.index')
            ->with($coverError ? 'error' : 'success', $coverError ?? 'Cập nhật truyện thành công');
    }

    public function destroy(Manga $manga)
    {
        DB::transaction(function () use ($manga) {
            // Xoá các trang của từng chương
            foreach ($manga->chapters as $chapter) {
                foreach ($chapter->pages as $page) {
                    // Xoá file ảnh nếu có
                    if ($page->image) {
                        try {
                            Storage::delete($page->image);
                        } catch (\Exception $e) {
                            // ignore
                        }
                    }
                    $page->delete();
                }
                $chapter->delete();
            }
            // Xoá ảnh bìa
            try {
                Storage::delete($manga->cover);
            } catch (\Exception $e) {
            }
            // detach genres rồi xoá manga
            $manga->genres()->detach();
            $manga->delete();
        });

        return redirect()->route('admin.mangas.index')->with('success', 'Đã xoá truyện');
    }

    /** Tải ảnh bìa lên nếu có chọn file; trả về câu báo lỗi nếu không tải được */
    private function uploadCover(Request $request, Manga $manga, ImageStore $images): ?string
    {
        if (!$request->hasFile('cover_file')) {
            return null;
        }
        try {
            $manga->update(['cover' => $images->cover($request->file('cover_file'), $manga)]);
        } catch (\Throwable $e) {
            report($e);

            return 'Đã lưu truyện nhưng chưa tải được ảnh bìa. ' . GoogleDrive::explain($e);
        }

        return null;
    }

    private function convertDriveLink($url, $size = 1000)
    {
        if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            $fileId = $matches[1];
            return "https://drive.google.com/thumbnail?id={$fileId}&sz=w{$size}";
        }
        return $url;
    }
}
