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

    public function test_home_ranks_by_views_and_filters_by_status(): void
    {
        $this->manga('Ít đọc', 'ongoing', 1);
        $this->manga('Đọc nhiều', 'completed', 50);
        $this->manga('Đọc vừa', 'ongoing', 10);

        $this->get('/')->assertOk()->assertViewHas(
            'ranking',
            fn ($ranking) => $ranking->pluck('title')->all() === ['Đọc nhiều', 'Đọc vừa', 'Ít đọc']
        );
        $this->get('/?status=completed')->assertOk()->assertSee('Đọc nhiều')->assertDontSee('Đọc vừa');
        $this->get('/?status=khong-co')->assertNotFound();
    }

    public function test_search_matches_author(): void
    {
        Manga::create(['title' => 'Truyện A', 'author' => 'Quy Sơn Ngọc']);
        Manga::create(['title' => 'Truyện B', 'author' => 'An Ni Vi']);

        $this->get('/search?q=Ngọc')->assertOk()->assertJsonCount(1)->assertJsonPath('0.author', 'Quy Sơn Ngọc');
    }

    public function test_admin_can_set_author_and_status(): void
    {
        $this->actingAs(User::factory()->create());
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

    private function manga(string $title, string $status, int $views): void
    {
        $manga = new Manga(['title' => $title, 'status' => $status]);
        $manga->views = $views;
        $manga->save();
    }
}
