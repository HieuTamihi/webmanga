<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_comment_with_text_and_sticker(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);

        $this->post(route('comments.store', $manga), ['name' => 'Bé Vịt', 'body' => '<b>Hay</b> quá', 'sticker' => 'yeu'])
            ->assertRedirect(route('manga.show', $manga) . '#binh-luan-1');
        $this->post(route('comments.store', $manga), ['name' => 'Bé Vịt', 'sticker' => 'vui'])->assertSessionHasNoErrors();
        $this->assertSame(2, Comment::count());

        $this->get(route('manga.show', $manga))->assertOk()
            ->assertSee('Bé Vịt')->assertSee('<b>Hay</b> quá')->assertSee('stickers/yeu.svg', false);
    }

    public function test_comment_on_a_chapter_shows_there_and_on_the_manga_page(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        [$one, $two] = $manga->chapters()->createMany([['number' => 1], ['number' => 2]]);
        $url = route('comments.store', $manga);

        $this->post($url, ['name' => 'Lan', 'body' => 'Chương này hay', 'chapter' => $one->id])
            ->assertRedirect(route('manga.read', [$manga, $one]) . '#binh-luan-1');
        $this->get(route('manga.read', [$manga, $one]))->assertOk()->assertSee('Chương này hay');
        $this->get(route('manga.read', [$manga, $two]))->assertOk()->assertDontSee('Chương này hay');
        $this->get(route('manga.show', $manga))->assertOk()->assertSee('Chương này hay')->assertSee('comment-chapter', false);

        $foreign = Manga::create(['title' => 'B'])->chapters()->create(['number' => 1]);
        $this->post($url, ['name' => 'Lan', 'body' => 'x', 'chapter' => $foreign->id])->assertNotFound();
    }

    public function test_every_sticker_has_an_image_and_can_be_sent(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        $this->assertCount(array_sum(array_map('count', Comment::STICKER_PACKS)), Comment::STICKERS);
        foreach (Comment::STICKERS as $key => $label) {
            $this->assertNotFalse(simplexml_load_file(public_path("stickers/{$key}.svg")), $key);
        }
        $this->post(route('comments.store', $manga), ['name' => 'Lan', 'sticker' => 'chu-spoil'])->assertSessionHasNoErrors();
        $this->get(route('manga.show', $manga))->assertOk()->assertSee('Nhãn dán: Cấm spoil');
    }

    public function test_bad_comments_are_rejected(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        $url = route('comments.store', $manga);

        $this->post($url, ['name' => 'A'])->assertSessionHasErrors('body');
        $this->post($url, ['body' => 'Hay'])->assertSessionHasErrors('name');
        $this->post($url, ['name' => 'A', 'sticker' => '../x'])->assertSessionHasErrors('sticker');
        $this->post($url, ['name' => 'A', 'body' => 'Spam', 'website' => 'http://x']);
        $this->assertSame(0, Comment::count());
    }

    public function test_only_admin_can_delete_comments_and_open_admin(): void
    {
        $manga = Manga::create(['title' => 'Truyện A']);
        $comment = $manga->comments()->create(['name' => 'A', 'body' => 'Hay']);

        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertRedirect(route('home'));
        $this->delete(route('admin.comments.destroy', $comment));
        $this->assertModelExists($comment);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('Hay');
        $this->delete(route('admin.comments.destroy', $comment));
        $this->assertModelMissing($comment);
    }

    public function test_only_first_registered_account_is_admin(): void
    {
        foreach (['a@example.com', 'b@example.com'] as $email) {
            $this->post('/register', ['name' => 'X', 'email' => $email, 'password' => 'password', 'password_confirmation' => 'password', 'is_admin' => 1]);
            $this->post('/logout');
        }
        $this->assertSame([true, false], User::orderBy('id')->get()->pluck('is_admin')->all());
    }

    public function test_rankings_by_day_month_and_year_use_vietnam_time(): void
    {
        [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn ($title) => Manga::create(['title' => $title]));
        $read = fn (Manga $manga, string $time, int $times) => collect(range(1, $times))->each(function () use ($manga, $time) {
            $this->travelTo(Carbon::parse($time, 'Asia/Ho_Chi_Minh'));
            $manga->addView();
        });
        $read($a, '2025-12-31 23:00', 9);
        $read($b, '2026-02-10 12:00', 5);
        $read($c, '2026-03-01 08:00', 3);
        $read($a, '2026-03-20 00:30', 2); // vẫn là ngày 19 theo giờ UTC

        $titles = fn (string $period) => Manga::mostRead($period)->pluck('period_views', 'title')->map(fn ($views) => (int) $views)->all();
        $this->assertSame(['A' => 2], $titles('day'));
        $this->assertSame(['C' => 3, 'A' => 2], $titles('month'));
        $this->assertSame(['B' => 5, 'C' => 3, 'A' => 2], $titles('year'));
        $this->assertSame(11, $a->fresh()->views);
        $this->get('/')->assertOk()->assertSee('Đọc nhiều nhất');
    }

    public function test_privacy_page_is_public_and_editable(): void
    {
        $this->get('/chinh-sach-bao-mat')->assertOk()->assertSee('Chính sách bảo mật')->assertSee('Google Drive');
        $this->put(route('admin.privacy.update'), ['privacy' => 'x'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.privacy.edit'))->assertOk()->assertSee('Khi bạn bình luận');
        $this->put(route('admin.privacy.update'), ['privacy' => 'Bản mới <b>'])->assertSessionHasNoErrors();
        $this->get(route('privacy'))->assertOk()->assertSee('Bản mới <b>')->assertDontSee('Khi bạn bình luận');
        $this->put(route('admin.privacy.update'), ['privacy' => '']);
        $this->get(route('privacy'))->assertOk()->assertSee('Khi bạn bình luận');
    }

    public function test_about_page_shows_text_from_settings(): void
    {
        $this->get(route('about'))->assertOk();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.about.edit'))->assertOk()->assertSee('là trang đọc truyện trực tuyến');
        $this->put(route('admin.about.update'), ['about' => 'Nhóm dịch Vịt Vàng'])->assertSessionHasNoErrors();
        $this->post(route('admin.settings.update'), ['site_title' => 'Vịt'])->assertSessionHasNoErrors();
        $this->get(route('about'))->assertOk()->assertSee('Nhóm dịch Vịt Vàng');
        $this->put(route('admin.about.update'), ['about' => '']);
        $this->get(route('about'))->assertOk()->assertSee('Vịt là trang đọc truyện trực tuyến');
    }
}
