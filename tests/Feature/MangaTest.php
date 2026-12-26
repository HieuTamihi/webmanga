<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MangaTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_counts_each_chapter_once_per_session(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        $first = $manga->chapters()->create(['number' => 1]);
        $second = $manga->chapters()->create(['number' => 2]);
        $updatedAt = $manga->fresh()->updated_at;
        $this->travel(1)->days();

        $this->get(route('manga.show', $manga))->assertOk();
        $this->assertSame(0, $manga->fresh()->views);

        $this->get(route('manga.read', [$manga, $first]))->assertOk();
        $this->get(route('manga.read', [$manga, $first]))->assertOk();
        $this->assertSame(1, $manga->fresh()->views);

        $this->get(route('manga.read', [$manga, $second]))->assertOk();
        $this->assertSame(2, $manga->fresh()->views);

        $this->flushSession();
        $this->get(route('manga.read', [$manga, $first]))->assertOk();
        $this->assertSame(3, $manga->fresh()->views);
        $this->assertEquals($updatedAt, $manga->fresh()->updated_at);
    }

    public function test_chapter_of_another_manga_is_not_found_or_counted(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        $chapter = Manga::create(['title' => 'Truyện B'])->chapters()->create(['number' => 1]);

        $this->get(route('manga.read', [$manga, $chapter]))->assertNotFound();
        $this->assertSame(0, $manga->fresh()->views);
    }

    public function test_home_slides_newest_first_and_filters_by_status(): void
    {
        foreach (['Truyện cũ' => 'completed', 'Truyện giữa' => 'ongoing', 'Truyện mới' => 'ongoing'] as $title => $status) {
            Manga::create(['title' => $title, 'status' => $status]);
            $this->travel(1)->hours();
        }

        $this->get('/')->assertOk()->assertViewHas(
            'newest',
            fn ($newest) => $newest->pluck('title')->all() === ['Truyện mới', 'Truyện giữa', 'Truyện cũ']
        );
        $this->get('/?status=completed')->assertOk()->assertSee('Truyện cũ')->assertDontSee('Truyện giữa');
        $this->get('/?status=khong-co')->assertNotFound();
    }

    public function test_home_lists_two_latest_chapters_and_marks_new_ones(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        Manga::create(['title' => 'Truyện B']);
        foreach ([1, 2, 3] as $number) {
            $chapter = $manga->chapters()->create(['number' => $number]);
            // 0 giờ 30 hôm nay và 23 giờ 30 hôm qua theo giờ Việt Nam
            $chapter->forceFill(['created_at' => Manga::today()->addMinutes($number === 3 ? 30 : -30)->utc()])->save();
        }

        $this->get('/')->assertOk()->assertViewHas('stories', function ($stories) {
            [$b, $a] = $stories->sortByDesc('id')->values()->all();

            return $b->latestChapters->isEmpty()
                && $a->latestChapters->pluck('is_new', 'number')->all() === [3 => true, 2 => false];
        });
    }

    public function test_story_list_puts_latest_chapter_first(): void
    {
        $genre = Genre::create(['name' => 'Cổ đại']);
        foreach (['A', 'B', 'C', 'D'] as $title) {
            Manga::create(['title' => $title])->genres()->attach($genre);
            $this->travel(1)->hours();
        }
        foreach (['B', 'C', 'A'] as $title) {
            Manga::firstWhere('title', $title)->chapters()->create(['number' => 1]);
            $this->travel(1)->hours();
        }

        foreach (['/', "/?genre={$genre->id}", '/?status=ongoing'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('stories', fn ($stories) => $stories->pluck('title')->all() === ['A', 'C', 'B', 'D']);
        }
        $this->get('/')->assertViewHas('newest', fn ($newest) => $newest->pluck('title')->all() === ['D', 'C', 'B', 'A']);
    }

    public function test_search_matches_author(): void
    {
        Manga::create(['title' => 'Truyện A', 'author' => 'Quy Sơn Ngọc']);
        Manga::create(['title' => 'Truyện B', 'author' => 'An Ni Vi']);

        $this->get('/search?q=Ngọc')->assertOk()->assertJsonCount(1)->assertJsonPath('0.author', 'Quy Sơn Ngọc');
    }

    public function test_admin_can_set_author_and_status(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = [
            'title' => 'Truyện A',
            'author' => 'Quy Sơn Ngọc',
            'status' => 'upcoming',
            'cover_url' => 'https://example.com/a.jpg',
            'genres' => [Genre::create(['name' => 'Cổ đại'])->id],
        ];

        $this->post(route('admin.mangas.store'), $data + ['chapter_number' => 1, 'chapter_title' => 'Chương 1'])
            ->assertSessionHasNoErrors();
        $manga = Manga::sole();
        $this->assertSame(['Quy Sơn Ngọc', 'upcoming'], [$manga->author, $manga->status]);

        $this->put(route('admin.mangas.update', $manga), ['status' => 'completed', 'author' => null] + $data)
            ->assertSessionHasNoErrors();
        $manga->refresh();
        $this->assertSame([null, 'completed'], [$manga->author, $manga->status]);

        $this->put(route('admin.mangas.update', $manga), ['status' => 'sai'] + $data)->assertSessionHasErrors('status');
    }
}
