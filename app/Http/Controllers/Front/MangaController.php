<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Manga;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Genre;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MangaController extends Controller
{
    /**
     * Homepage – newest mangas slider and story list, optionally filtered by ?genre=ID or ?status=KEY.
     */
    public function index(Request $request)
    {
        $genre = $request->filled('genre') ? Genre::findOrFail($request->integer('genre')) : null;

        $status = $request->query('status');
        abort_if($status !== null && !(is_string($status) && isset(Manga::STATUSES[$status])), 404);

        $newest = $genre || $status ? collect() : Manga::latest()->take(12)->get();
        $stories = ($genre ? $genre->mangas() : Manga::query())
            ->when($status, fn ($query) => $query->where('status', $status))
            // Truyện vừa thêm chương lên đầu; truyện chưa có chương xếp sau cùng, theo ngày tạo
            ->withMax('chapters', 'created_at')
            ->orderByDesc('chapters_max_created_at')
            ->orderByDesc('mangas.created_at')
            ->orderByDesc('mangas.id')
            ->paginate(20)
            ->withQueryString()
            ->fragment('stories');

        Manga::loadLatestChapters($stories->getCollection());

        $rankings = [
            'day' => Manga::mostRead('day'),
            'month' => Manga::mostRead('month'),
            'year' => Manga::mostRead('year'),
        ];

        return view('dashboard', compact('genre', 'status', 'newest', 'stories', 'rankings'));
    }

    /**
     * Manga detail page with chapter list.
     */
    public function show(Manga $manga)
    {
        $manga->load('genres', 'chapters');
        $comments = $this->comments($manga);

        return view('front.manga.show', compact('manga', 'comments'));
    }

    /**
     * Privacy policy; the text is edited in the admin.
     */
    public function privacy()
    {
        return view('front.privacy', ['privacy' => Setting::privacyText()]);
    }

    /**
     * About page; the text is edited in the admin.
     */
    public function about()
    {
        return view('front.about', [
            'about' => Setting::aboutText(),
            'stats' => [
                'truyện' => Manga::count(),
                'chương' => Chapter::count(),
                'lượt đọc' => (int) Manga::sum('views'),
            ],
        ]);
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
        $comments = $this->comments($chapter);
        return view('front.manga.read', compact('manga', 'chapter', 'prev', 'next', 'chapters', 'comments'));
    }

    /**
     * Newest comments first, each with its replies: all of a manga, or only those of one chapter.
     */
    private function comments(Manga|Chapter $target)
    {
        return $target->comments()->whereNull('parent_id')
            ->with('user', 'chapter:id,manga_id,number', 'replies.user', 'replies.replyTo:id,name')->latest('id')
            ->paginate(Comment::PER_PAGE, ['*'], 'trang-binh-luan')
            ->fragment('binh-luan');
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
        $manga->addView();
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
