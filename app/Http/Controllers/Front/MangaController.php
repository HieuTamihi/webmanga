<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Manga;
use App\Models\Chapter;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MangaController extends Controller
{
    /**
     * Homepage – most read and newest mangas, optionally filtered by ?genre=ID or ?status=KEY.
     */
    public function index(Request $request)
    {
        $genre = $request->filled('genre') ? Genre::findOrFail($request->integer('genre')) : null;

        $status = $request->query('status');
        abort_if($status !== null && !(is_string($status) && isset(Manga::STATUSES[$status])), 404);

        $ranking = $genre || $status ? collect() : Manga::orderByDesc('views')->latest()->take(5)->get();
        $latest = ($genre ? $genre->mangas() : Manga::query())
            ->when($status, fn ($query) => $query->where('status', $status))
            ->withCount('chapters')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->fragment('latest');

        return view('dashboard', compact('genre', 'status', 'ranking', 'latest'));
    }

    /**
     * Manga detail page with chapter list.
     */
    public function show(Manga $manga)
    {
        $manga->load('genres', 'chapters');
        return view('front.manga.show', compact('manga'));
    }

    /**
     * Reading view for a chapter.
     */
    public function read(Request $request, Manga $manga, Chapter $chapter)
    {
        $this->countView($request, $manga, $chapter);

        $chapter->load(['pages' => fn($q)=>$q->orderBy('page_number')]);
        // load all chapters for dropdown
        $chapters = $manga->chapters()->orderBy('number')->get();
        // previous/next chapter ids
        $prev = $manga->chapters()->where('number', '<', $chapter->number)->orderByDesc('number')->first();
        $next = $manga->chapters()->where('number', '>', $chapter->number)->orderBy('number')->first();
        return view('front.manga.read', compact('manga', 'chapter', 'prev', 'next', 'chapters'));
    }

    /**
     * Count one view per chapter per session, so reloading a page does not inflate the ranking.
     */
    private function countView(Request $request, Manga $manga, Chapter $chapter): void
    {
        $key = 'read_chapters.' . $chapter->id;
        if ($request->session()->has($key)) {
            return;
        }
        $request->session()->put($key, true);
        // Lượt đọc không phải là một lần cập nhật truyện nên giữ nguyên updated_at
        Manga::withoutTimestamps(fn () => $manga->increment('views'));
    }

    /**
     * AJAX search by title or author – returns JSON list of mangas (id,title,author,cover).
     */
    public function search(Request $request)
    {
        $q = $request->input('q');
        if (!$q) {
            return response()->json([]);
        }
        $results = Manga::where('title', 'like', '%' . $q . '%')
            ->orWhere('author', 'like', '%' . $q . '%')
            ->take(10)
            ->get(['id', 'title', 'author', 'cover']);
        return response()->json($results);
    }
}
