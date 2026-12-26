<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplyTest extends TestCase
{
    use RefreshDatabase;

    private function send(Manga $manga, array $data)
    {
        return $this->post(route('comments.store', $manga), $data + ['name' => 'Lan', 'body' => 'Hay']);
    }

    public function test_replies_stay_under_the_root_comment_and_its_chapter(): void
    {
        $manga = Manga::create(['title' => 'A']);
        $chapter = $manga->chapters()->create(['number' => 1]);
        $this->send($manga, ['chapter' => $chapter->id]);
        $root = Comment::sole();

        // Trả lời từ trang truyện vẫn thuộc chương của bình luận gốc
        $this->send($manga, ['name' => 'Bình', 'body' => 'Đồng ý', 'reply_to' => $root->id]);
        $first = Comment::latest('id')->first();
        $this->send($manga, ['name' => 'Chi', 'body' => 'Mình cũng vậy', 'reply_to' => $first->id, 'chapter' => $chapter->id])
            ->assertRedirect(route('manga.read', [$manga, $chapter]) . '#binh-luan-3')->assertSessionHas('commented', 3);
        $second = Comment::latest('id')->first();
        $this->assertSame([$root->id, $first->id, $chapter->id], [$second->parent_id, $second->reply_to_id, $second->chapter_id]);
        foreach ([route('manga.show', $manga), route('manga.read', [$manga, $chapter])] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder(['Hay', 'Đồng ý', 'Trả lời Bình', 'Mình cũng vậy']);
        }

        $other = Manga::create(['title' => 'B']);
        $this->send($other, ['reply_to' => $root->id])->assertSessionHasErrors(['reply_to' => 'Bình luận bạn trả lời đã bị xoá.']);
        $this->send($manga, ['reply_to' => 999])->assertSessionHasErrors('reply_to');
        $this->assertSame(3, Comment::count());

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('trả lời Bình');
        $this->delete(route('admin.comments.destroy', $root));
        $this->assertSame(0, Comment::count());
    }

    public function test_link_opens_the_page_that_holds_the_comment(): void
    {
        $manga = Manga::create(['title' => 'A']);
        $root = $manga->comments()->create(['name' => 'Lan', 'body' => 'Bình luận cũ']);
        $reply = $manga->comments()->create(['name' => 'Bình', 'body' => 'Trả lời cũ', 'parent_id' => $root->id, 'reply_to_id' => $root->id]);
        foreach (range(1, 15) as $i) {
            $manga->comments()->create(['name' => 'Chi', 'body' => 'x']);
        }

        $this->get(route('manga.show', $manga))->assertDontSee('Trả lời cũ')->assertSee('17 bình luận');
        $url = route('manga.show', $manga) . '?trang-binh-luan=2';
        $this->get(route('comments.show', $reply))->assertRedirect("{$url}#binh-luan-{$reply->id}");
        $this->get($url)->assertOk()->assertSee('Trả lời cũ');
        $this->send($manga, ['body' => '', 'reply_to' => $reply->id])->assertRedirect("{$url}#binh-luan-{$reply->id}")->assertSessionHasErrors('body');
    }

    public function test_bell_reports_replies_to_own_comments(): void
    {
        $manga = Manga::create(['title' => 'A']);
        $member = User::factory()->create();
        $guest = $manga->comments()->create(['name' => 'Lan', 'body' => 'a']);
        $mine = $manga->comments()->create(['name' => 'Tôi', 'body' => 'b', 'user_id' => $member->id]);
        $reply = fn (Comment $to, array $data) => $manga->comments()->create($data + ['parent_id' => $to->id, 'reply_to_id' => $to->id]);
        $self = $reply($guest, ['name' => 'Lan', 'body' => 'tự trả lời']);
        $answer = $reply($guest, ['name' => 'Bình', 'body' => 'Chuẩn']);
        $reply($mine, ['name' => 'Chi', 'sticker' => 'ma-hu']);
        $reply($mine, ['name' => 'Tôi', 'body' => 'c', 'user_id' => $member->id]);

        $this->getJson('/thong-bao')->assertExactJson([]);
        $this->getJson("/thong-bao?binh-luan={$guest->id},{$self->id}")->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Bình')->assertJsonPath('0.text', 'đã trả lời bạn: Chuẩn')->assertJsonPath('0.url', route('comments.show', $answer));
        $this->actingAs($member)->getJson('/thong-bao')->assertJsonCount(1)
            ->assertJsonPath('0.text', 'đã trả lời bạn bằng nhãn dán')->assertJsonPath('0.icon', asset('stickers/ma-hu.svg'));
    }
}
