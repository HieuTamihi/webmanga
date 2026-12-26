<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Manga;
use App\Models\Setting;
use App\Models\User;
use App\Services\DriveScript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    private Manga $manga;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->manga = Manga::create(['title' => 'Truyện A']);
        config(['services.google_drive' => ['client_id' => 'id', 'client_secret' => 'secret']]);
    }

    private function image(string $name = '1.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function start(array $data)
    {
        return $this->postJson(route('admin.upload.start', $this->manga), $data);
    }

    private function sendPage(int $chapter, int $number)
    {
        return $this->postJson(route('admin.upload.page', [$this->manga, $chapter]), ['page_number' => $number, 'image' => $this->image()]);
    }

    public function test_chapter_is_uploaded_to_server_and_can_be_replaced(): void
    {
        $id = $this->start(['number' => 3, 'title' => 'Mở đầu'])->assertOk()->json('id');
        foreach ([2, 1, 3] as $number) {
            $this->sendPage($id, $number)->assertOk();
        }
        $chapter = $this->manga->chapters()->sole();
        $this->assertSame([3, 'Mở đầu', 3], [$chapter->number, $chapter->title, $chapter->pages()->count()]);
        $old = $chapter->pages()->pluck('image_path');
        Storage::disk('public')->assertExists($old->all());
        $this->get(route('manga.read', [$this->manga, $chapter]))->assertOk()->assertSee(asset('storage/' . $old[0]));

        $this->start(['number' => 3])->assertStatus(409);
        $this->start(['number' => 3, 'replace' => 1])->assertOk()->assertJson(['id' => $id]);
        $this->sendPage($id, 1)->assertOk();
        $this->postJson(route('admin.upload.finish', [$this->manga, $id]), ['total' => 1])->assertOk();
        $this->assertSame(1, $chapter->pages()->count());
        Storage::disk('public')->assertMissing($old->all());
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_bad_uploads_are_refused(): void
    {
        $id = $this->start(['number' => 1])->json('id');
        $this->postJson(route('admin.upload.page', [$this->manga, $id]), [
            'page_number' => 1, 'image' => new UploadedFile(__FILE__, 'a.jpg', 'image/jpeg', null, true),
        ])->assertStatus(422);
        $other = Manga::create(['title' => 'B']);
        $this->postJson(route('admin.upload.page', [$other, $id]), ['page_number' => 1, 'image' => $this->image()])->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->sendPage($id, 1)->assertForbidden();
    }

    public function test_images_go_to_connected_drive_and_folders_are_reused(): void
    {
        Setting::create([])->forceFill(['drive_refresh_token' => 'refresh'])->save();
        $files = 0;
        Http::fake(function (Request $request) use (&$files) {
            return match (true) {
                str_contains($request->url(), 'oauth2.googleapis.com') => Http::response(['access_token' => 'access']),
                str_contains($request->url(), '/upload/') => Http::response(['id' => 'file' . ++$files]),
                str_contains($request->url(), '/permissions') => Http::response(['id' => 'p']),
                $request->method() === 'GET' => Http::response(['files' => []]),
                default => Http::response(['id' => 'folder-' . $request['appProperties']['webmanga']]),
            };
        });

        $id = $this->start(['number' => 1])->assertOk()->json('id');
        $this->sendPage($id, 1)->assertOk();
        $this->sendPage($id, 2)->assertOk();

        $this->assertSame(
            ['https://drive.google.com/thumbnail?id=file1&sz=w1600', 'https://drive.google.com/thumbnail?id=file2&sz=w1600'],
            $this->manga->chapters()->sole()->pages()->orderBy('page_number')->pluck('image_path')->all()
        );
        // 1 token, 3 thư mục (tìm + tạo), 1 quyền xem, 2 ảnh
        Http::assertSentCount(10);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/upload/')
            && str_contains($request->body(), "folder-chapter-{$id}") && str_contains($request->body(), 'image/png'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_drive_connection_flow_and_error_message(): void
    {
        $url = $this->get(route('admin.drive.connect'))->assertRedirect()->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->get(route('admin.drive.callback', ['state' => 'sai', 'code' => 'x']))->assertForbidden();

        Http::fake(fn (Request $request) => match (true) {
            str_contains($request->url(), 'oauth2') => Http::response(['access_token' => 'a', 'refresh_token' => 'bi-mat', 'scope' => $query['scope']]),
            str_contains(urldecode($request->url()), "value='root'") => Http::response(['files' => [['id' => 'root']]]),
            str_contains($request->url(), '/permissions') => Http::response([]),
            default => Http::response(['error' => ['message' => 'Drive API has not been used']], 403),
        });
        $this->get(route('admin.drive.connect'));
        $this->get(route('admin.drive.callback', ['state' => session('drive_state'), 'code' => 'x']))
            ->assertRedirect(route('admin.settings.edit'))->assertSessionHas('success');
        $this->assertSame('bi-mat', Setting::sole()->drive_refresh_token);
        $this->assertStringNotContainsString('bi-mat', Setting::sole()->getRawOriginal('drive_refresh_token'));

        $this->start(['number' => 1])->assertStatus(502)->assertJson(['message' => 'Google Drive báo: Drive API has not been used']);
        $this->delete(route('admin.drive.disconnect'));
        $this->assertNull(Setting::sole()->drive_refresh_token);
    }

    public function test_images_go_through_apps_script(): void
    {
        $url = 'https://script.google.com/macros/s/AKfy_-1/exec';
        $this->put(route('admin.drive.script'), ['script_url' => 'https://example.com/exec'])->assertSessionHasErrors('script_url');

        $reply = '<html>Đăng nhập</html>';
        Http::fake([$url => function () use (&$reply) {
            return Http::response($reply);
        }]);
        $this->put(route('admin.drive.script'), ['script_url' => $url])->assertSessionHas('error');
        $this->assertNull(Setting::first()?->drive_script_url);

        $reply = ['ok' => true, 'id' => 'anh1'];
        $this->put(route('admin.drive.script'), ['script_url' => $url])->assertSessionHas('success');
        $id = $this->start(['number' => 1])->assertOk()->json('id');
        $this->sendPage($id, 1)->assertOk();
        $this->assertSame('https://drive.google.com/thumbnail?id=anh1&sz=w1600', $this->manga->chapters()->sole()->pages()->sole()->image_path);
        preg_match('/KEY = "(\w+)"/', app(DriveScript::class)->code(), $key);
        Http::assertSent(fn (Request $request) => ($request['name'] ?? '') === '001.png' && $request['key'] === $key[1]
            && $request['folders'][1] === ['key' => "chapter-{$id}", 'name' => 'Chương 1'] && base64_decode($request['image']) === $this->image()->getContent());
        $this->assertSame([], Storage::disk('public')->allFiles());

        $reply = ['error' => 'Hết dung lượng'];
        $this->sendPage($id, 2)->assertStatus(502)->assertJson(['message' => 'Apps Script báo: Hết dung lượng']);
        $this->delete(route('admin.drive.disconnect'));
        $this->assertNull(Setting::sole()->drive_script_url);
    }

    public function test_forms_keep_input_and_chapter_title_is_optional(): void
    {
        $genre = Genre::create(['name' => 'Hài']);
        $create = route('admin.mangas.create');
        $this->from($create)->post(route('admin.mangas.store'), ['status' => 'ongoing', 'genres' => [$genre->id], 'page_urls' => 'https://a.test/1.jpg', 'cover_url' => 'https://a.test/b.jpg'])
            ->assertRedirect($create)->assertSessionHasErrors(['title' => 'Bạn chưa nhập tiêu đề.']);
        $this->get($create)->assertSee('https://a.test/1.jpg')->assertSee('value="' . $genre->id . '" checked', false);

        $keep = ['X-Keep-Form' => '1'];
        $this->postJson(route('admin.mangas.store'), ['title' => 'B', 'status' => 'ongoing'], $keep)
            ->assertStatus(422)->assertJsonPath('errors.genres.0', 'Bạn chưa chọn thể loại nào.');

        $this->get(route('admin.chapters.create', $this->manga))->assertOk()->assertSee('value="1"', false);
        $this->postJson(route('admin.chapters.store', $this->manga), ['number' => 1, 'page_urls' => 'https://a.test/1.jpg'], $keep)
            ->assertOk()->assertExactJson(['redirect' => route('admin.mangas.edit', $this->manga)]);
        $chapter = $this->manga->chapters()->sole();
        $this->assertNull($chapter->title);
        $this->put(route('admin.chapters.update', [$this->manga, $chapter]), ['number' => 2, 'title' => ''])->assertSessionHasNoErrors();
        $this->assertSame([2, null], [$chapter->fresh()->number, $chapter->fresh()->title]);
    }

    public function test_logo_can_be_replaced_and_removed(): void
    {
        $save = fn (array $data) => $this->post(route('admin.settings.update'), ['site_title' => 'Vịt'] + $data)->assertSessionHasNoErrors();
        $save(['logo' => $this->image()]);
        $first = Setting::sole()->logo;
        $save([]);
        $this->assertSame($first, Setting::sole()->logo);
        $save(['logo' => $this->image('2.png'), 'remove_logo' => 1]);
        $second = Setting::sole()->logo;
        Storage::disk('public')->assertMissing($first)->assertExists($second);
        $save(['remove_logo' => 1]);
        $this->assertNull(Setting::sole()->logo);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_new_manga_without_first_chapter_continues_to_folder_upload(): void
    {
        $genre = Genre::create(['name' => 'Hài'])->id;
        $response = $this->post(route('admin.mangas.store'), ['title' => 'Mới', 'status' => 'ongoing', 'genres' => [$genre], 'cover_file' => $this->image()]);
        $manga = Manga::where('title', 'Mới')->sole();
        $response->assertRedirect(route('admin.upload.create', $manga))->assertSessionHas('success');
        $this->assertStringStartsWith(asset('storage/manga-' . $manga->id), $manga->cover);

        $this->put(route('admin.mangas.update', $manga), ['title' => 'Mới 2', 'status' => 'ongoing', 'genres' => [$genre]])->assertSessionHasNoErrors();
        $this->assertSame($manga->cover, $manga->fresh()->cover);
        foreach (['admin.mangas.create' => [], 'admin.mangas.edit' => $manga, 'admin.upload.create' => $manga, 'admin.settings.edit' => []] as $name => $params) {
            $this->get(route($name, $params))->assertOk();
        }
    }
}
