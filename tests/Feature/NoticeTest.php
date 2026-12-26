<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_followed_mangas_report_chapters_added_after_following(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        [$a, $b] = [Manga::create(['title' => 'A']), Manga::create(['title' => 'B'])];
        $a->chapters()->create(['number' => 1]);
        $this->travel(1)->minutes();
        $since = now()->timestamp;
        $this->travel(1)->minutes();
        $a->chapters()->createMany([['number' => 2], ['number' => 3]]);
        $b->chapters()->create(['number' => 1]);
        $this->travel(1)->days();
        $a->chapters()->create(['number' => 4]);

        $this->getJson("/thong-bao?theo-doi={$a->id}:{$since}")->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.text', 'có chương 4')
            ->assertJsonPath('1.text', 'có 2 chương mới, tới chương 3')
            ->assertJsonPath('1.title', 'A')
            ->assertJsonPath('1.url', route('manga.read', [$a, $a->chapters()->firstWhere('number', 3)]));
        foreach (['', '?theo-doi=', '?theo-doi=x:y,1', '?theo-doi[]=1:2', '?theo-doi=999:0'] as $query) {
            $this->getJson("/thong-bao{$query}")->assertOk()->assertExactJson([]);
        }
        $this->travel(40)->days();
        $this->getJson("/thong-bao?theo-doi={$a->id}:{$since}")->assertExactJson([]);
    }

    public function test_admin_sends_and_removes_announcements(): void
    {
        $send = fn (array $data) => $this->post(route('admin.announcements.store'), $data);
        $send(['body' => 'x'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $send(['body' => '', 'link' => 'javascript:alert(1)'])->assertSessionHasErrors(['body', 'link']);
        $send(['body' => 'Tuần này nghỉ'])->assertSessionHasNoErrors();
        $this->get(route('admin.announcements.index'))->assertOk()->assertSee('Tuần này nghỉ');
        $this->getJson('/thong-bao')->assertJsonCount(1)->assertJsonPath('0.text', 'Tuần này nghỉ')->assertJsonPath('0.url', null);
        $this->delete(route('admin.announcements.destroy', Announcement::sole()));
        $this->getJson('/thong-bao')->assertExactJson([]);
    }

    public function test_admin_menu_counts_comments_until_they_are_opened(): void
    {
        $this->actingAs($admin = User::factory()->create(['is_admin' => true]));
        $manga = Manga::create(['title' => 'A']);
        $manga->comments()->create(['name' => 'Lan', 'body' => 'Hay']);
        $manga->comments()->create(['name' => 'Tôi', 'body' => 'Cảm ơn', 'user_id' => $admin->id]);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('menu-badge', false);
        $this->assertSame(1, $admin->fresh()->newCommentsCount());
        $this->travel(1)->minutes();
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('chip-new', false)->assertDontSee('menu-badge', false);
        $this->get(route('admin.comments.index'))->assertDontSee('chip-new', false);
    }
}
