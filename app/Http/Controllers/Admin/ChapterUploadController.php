<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Manga;
use App\Services\GoogleDrive;
use App\Services\ImageStore;
use Illuminate\Http\Request;

/**
 * Tải nhiều chương từ một thư mục ảnh. Trình duyệt gọi lần lượt cho từng chương:
 * start (tạo chương) -> page (mỗi ảnh một lần) -> finish (bỏ ảnh thừa của bản cũ).
 */
class ChapterUploadController extends Controller
{
    public function __construct(private ImageStore $images)
    {
    }

    public function create(Manga $manga)
    {
        return view('admin.chapters.upload', [
            'manga' => $manga,
            'existing' => $manga->chapters()->pluck('number'),
            'toDrive' => $this->images->drive->connected(),
        ]);
    }

    public function start(Request $request, Manga $manga)
    {
        $data = $request->validate([
            'number' => 'required|integer|min:1|max:4294967295',
            'title' => 'nullable|string|max:255',
            'replace' => 'boolean',
        ]);

        $chapter = $manga->chapters()->where('number', $data['number'])->first();
        if ($chapter && !$request->boolean('replace')) {
            return response()->json(['message' => "Chương {$data['number']} đã có."], 409);
        }
        if (!$chapter) {
            $chapter = $manga->chapters()->create(['number' => $data['number'], 'title' => $data['title'] ?? null]);
        } elseif (!empty($data['title'])) {
            $chapter->update(['title' => $data['title']]);
        }

        return $this->storing(function () use ($chapter) {
            $this->images->prepare($chapter);

            return ['id' => $chapter->id];
        });
    }

    public function page(Request $request, Manga $manga, Chapter $chapter)
    {
        $request->validate([
            'page_number' => 'required|integer|min:1|max:5000',
            'image' => ['required', ...ImageStore::RULES],
        ]);

        return $this->storing(function () use ($request, $chapter) {
            $number = $request->integer('page_number');
            $path = $this->images->page($request->file('image'), $chapter, $number);
            $chapter->pages()->updateOrCreate(['page_number' => $number], ['image_path' => $path]);

            return ['ok' => true];
        });
    }

    public function finish(Request $request, Manga $manga, Chapter $chapter)
    {
        $data = $request->validate(['total' => 'required|integer|min:1|max:5000']);
        $chapter->pages()->where('page_number', '>', $data['total'])->get()->each->delete();

        return response()->json(['ok' => true]);
    }

    private function storing(callable $work)
    {
        try {
            return response()->json($work());
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => GoogleDrive::explain($e)], 502);
        }
    }
}
