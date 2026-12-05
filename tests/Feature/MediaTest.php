<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    /** Path of the stub admin layout created by this test (null when it already existed). */
    protected ?string $createdLayoutStub = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Standalone support: until Worker 5 wires routes/admin-media.php in
        // bootstrap/app.php, load it here when the route is not registered.
        if (! Route::has('admin.media.index')) {
            require base_path('routes/admin-media.php');
        }

        // Standalone support: the `auth` middleware redirects guests to the
        // `login` route (Worker 5). Register a dummy one until it exists.
        if (! Route::has('login')) {
            Route::get('/login', fn () => 'login')->name('login');
        }

        // Standalone support: media views extend layouts.admin (Worker 5).
        // Stub a minimal layout until it exists so the index can render.
        if (! view()->exists('layouts.admin')) {
            $path = resource_path('views/layouts/admin.blade.php');
            File::ensureDirectoryExists(dirname($path));
            File::put($path, <<<'BLADE'
                <!DOCTYPE html>
                <html lang="ar" dir="rtl">
                <head><meta charset="utf-8"><title>@yield('title', 'لوحة التحكم')</title></head>
                <body>@yield('content')</body>
                </html>
                BLADE);
            $this->createdLayoutStub = $path;
        }

        // Standalone support: the contents table belongs to Worker 1. Create
        // a minimal version when it does not exist yet, so the
        // published-reference tests can run.
        if (! Schema::hasTable('contents')) {
            Schema::create('contents', function ($table) {
                $table->id();
                $table->string('status')->default('draft');
                $table->json('blocks')->nullable();
                $table->timestamps();
            });
        }

        // Media management is admin + editor only: the test user is an admin
        // (the `role` column belongs to Worker 4; fall back gracefully).
        $this->user = User::factory()->create();
        if (Schema::hasColumn('users', 'role')) {
            DB::table('users')->where('id', $this->user->id)->update(['role' => 'admin']);
            $this->user->refresh();
        }
    }

    protected function tearDown(): void
    {
        // Remove files written to public/media by the service during the test
        // (never touch the seeded media/seed/ placeholders).
        foreach (Media::all() as $media) {
            if (str_starts_with($media->path, 'media/seed/')) {
                continue;
            }
            $full = public_path($media->path);
            if (File::exists($full)) {
                File::delete($full);
            }
        }

        if ($this->createdLayoutStub !== null && File::exists($this->createdLayoutStub)) {
            File::delete($this->createdLayoutStub);
        }

        parent::tearDown();
    }

    protected function storeFakeImage(string $name = 'photo.png', ?string $folder = null): Media
    {
        return app(MediaService::class)->store(
            UploadedFile::fake()->image($name, 800, 600),
            $folder,
            $this->user
        );
    }

    protected function addContentReference(int $mediaId, string $status = 'published', string $blockType = 'image'): void
    {
        $data = $blockType === 'gallery'
            ? ['media_ids' => [$mediaId]]
            : ['media_id' => $mediaId];

        // The contents table (Worker 1) requires content_type_id, author_id,
        // title and slug: create a content type on the fly when needed.
        $typeId = DB::table('content_types')->where('slug', 'post')->value('id');
        if ($typeId === null) {
            $typeId = DB::table('content_types')->insertGetId([
                'name' => 'مقال',
                'slug' => 'post',
                'fields' => '[]',
                'is_builtin' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('contents')->insert([
            'content_type_id' => $typeId,
            'author_id' => $this->user->id,
            'title' => 'مقال تجريبي',
            'slug' => 'test-post-' . uniqid(),
            'status' => $status,
            'blocks' => json_encode([['type' => $blockType, 'data' => $data]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.media.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_media_index(): void
    {
        $this->storeFakeImage();

        $this->actingAs($this->user)
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSee('الوسائط')
            ->assertSee('photo.png');
    }

    public function test_upload_stores_file_and_record(): void
    {
        $response = $this->actingAs($this->user)->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('my-photo.png', 800, 600),
            'folder' => 'مقالات',
            'alt' => 'صورة تجريبية',
        ]);

        $response->assertRedirect(route('admin.media.index'));
        $this->assertDatabaseCount('media', 1);

        $media = Media::first();
        $this->assertSame('my-photo.png', $media->original_name);
        $this->assertSame('مقالات', $media->folder);
        $this->assertSame('صورة تجريبية', $media->alt);
        $this->assertSame('image/png', $media->mime);
        $this->assertSame(800, $media->width);
        $this->assertSame(600, $media->height);
        $this->assertMatchesRegularExpression('#^media/\d{4}/\d{2}/#', $media->path);
        $this->assertFileExists(public_path($media->path));
        $this->assertStringContainsString($media->path, $media->url);
    }

    public function test_upload_rejects_bad_mime(): void
    {
        $response = $this->actingAs($this->user)->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('media', 0);
    }

    public function test_upload_rejects_oversize_file(): void
    {
        $response = $this->actingAs($this->user)->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->create('big.png', 6000, 'image/png'), // 6000 KB > 5120 KB
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('media', 0);
    }

    public function test_service_store_rejects_bad_mime_directly(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(MediaService::class)->store(
            UploadedFile::fake()->create('evil.exe', 10, 'application/octet-stream'),
            null,
            $this->user
        );
    }

    public function test_delete_removes_file_and_record(): void
    {
        $media = $this->storeFakeImage();
        $path = public_path($media->path);
        $this->assertFileExists($path);

        $this->actingAs($this->user)
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect(route('admin.media.index'));

        $this->assertDatabaseCount('media', 0);
        $this->assertFileDoesNotExist($path);
    }

    public function test_delete_refuses_when_referenced_by_published_image_block(): void
    {
        $media = $this->storeFakeImage();
        $this->addContentReference($media->id, 'published', 'image');

        $this->actingAs($this->user)
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('media', ['id' => $media->id]);
        $this->assertFileExists(public_path($media->path));
    }

    public function test_delete_refuses_when_referenced_by_published_gallery_block(): void
    {
        $media = $this->storeFakeImage();
        $this->addContentReference($media->id, 'published', 'gallery');

        $this->expectException(\InvalidArgumentException::class);

        app(MediaService::class)->delete($media);
    }

    public function test_delete_allowed_when_referenced_only_by_draft_content(): void
    {
        $media = $this->storeFakeImage();
        $this->addContentReference($media->id, 'draft', 'image');

        app(MediaService::class)->delete($media);

        $this->assertDatabaseCount('media', 0);
    }

    public function test_search_filters_by_name_or_alt(): void
    {
        $this->storeFakeImage('cat-photo.png');
        $other = $this->storeFakeImage('dog-photo.png');
        $other->update(['alt' => 'كلب يجري']);

        $this->actingAs($this->user)
            ->get(route('admin.media.index', ['q' => 'cat-photo']))
            ->assertOk()
            ->assertSee('cat-photo.png')
            ->assertDontSee('dog-photo.png');

        $this->actingAs($this->user)
            ->get(route('admin.media.index', ['q' => 'كلب']))
            ->assertOk()
            ->assertSee('dog-photo.png')
            ->assertDontSee('cat-photo.png');
    }

    public function test_folder_filter_limits_results(): void
    {
        $this->storeFakeImage('a.png', 'مقالات');
        $this->storeFakeImage('b.png', 'منتجات');

        $this->actingAs($this->user)
            ->get(route('admin.media.index', ['folder' => 'مقالات']))
            ->assertOk()
            ->assertSee('a.png')
            ->assertDontSee('b.png');
    }

    public function test_update_alt_text(): void
    {
        $media = $this->storeFakeImage();

        $this->actingAs($this->user)
            ->put(route('admin.media.update', $media), ['alt' => 'نص بديل جديد'])
            ->assertRedirect(route('admin.media.index'));

        $this->assertSame('نص بديل جديد', $media->fresh()->alt);
    }

    public function test_author_role_is_forbidden(): void
    {
        // The `role` column belongs to Worker 4; skip until it exists.
        if (! Schema::hasColumn('users', 'role')) {
            $this->markTestSkipped('users.role column not present yet (Worker 4).');
        }

        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)
            ->get(route('admin.media.index'))
            ->assertForbidden();
    }
}
