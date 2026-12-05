<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Services\BlockService;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CmsTestSupport;
use Tests\TestCase;

class BlockEditorTest extends TestCase
{
    use RefreshDatabase;

    protected BlockService $service;

    protected function setUp(): void
    {
        CmsTestSupport::aliasStubModels();

        parent::setUp();

        CmsTestSupport::createStubTables();

        $this->service = new BlockService();
    }

    public function test_types_returns_all_eight_block_types_with_labels(): void
    {
        $types = $this->service->types();

        $this->assertCount(8, $types);
        $this->assertEquals(
            ['paragraph', 'heading', 'image', 'quote', 'list', 'gallery', 'button', 'divider'],
            array_keys($types)
        );
        $this->assertSame('فقرة', $types['paragraph']['label']);
        $this->assertSame('عنوان', $types['heading']['label']);
        $this->assertContains('media_id', $types['image']['fields']);
        $this->assertSame([], $types['divider']['fields']);
    }

    public function test_empty_returns_one_empty_paragraph_block(): void
    {
        $this->assertSame(
            [['type' => 'paragraph', 'data' => ['text' => '']]],
            $this->service->empty()
        );
    }

    public function test_validate_accepts_a_valid_mix_of_all_block_types(): void
    {
        $mediaId = $this->createMedia();

        $blocks = [
            ['type' => 'paragraph', 'data' => ['text' => 'فقرة نصية']],
            ['type' => 'heading', 'data' => ['text' => 'عنوان', 'level' => 2]],
            ['type' => 'image', 'data' => ['media_id' => $mediaId]],
            ['type' => 'quote', 'data' => ['text' => 'اقتباس', 'cite' => 'المصدر']],
            ['type' => 'list', 'data' => ['items' => ['أول', 'ثانٍ'], 'ordered' => false]],
            ['type' => 'gallery', 'data' => ['media_ids' => [$mediaId]]],
            ['type' => 'button', 'data' => ['text' => 'اقرأ المزيد', 'url' => '/blog']],
            ['type' => 'divider', 'data' => []],
        ];

        $this->assertTrue($this->service->validate($blocks));
    }

    public function test_validate_rejects_unknown_block_type(): void
    {
        $this->assertFalse($this->service->validate([
            ['type' => 'video', 'data' => ['url' => 'https://example.com/v.mp4']],
        ]));
    }

    public function test_validate_rejects_missing_required_data(): void
    {
        $this->assertFalse($this->service->validate([
            ['type' => 'paragraph', 'data' => []],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'paragraph', 'data' => ['text' => '   ']],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'heading', 'data' => ['text' => 'عنوان']],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'heading', 'data' => ['text' => 'عنوان', 'level' => 5]],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'image', 'data' => []],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'quote', 'data' => ['cite' => 'مصدر']],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'list', 'data' => ['items' => []]],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'list', 'data' => ['items' => ['']]],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'gallery', 'data' => ['media_ids' => []]],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'button', 'data' => ['text' => 'زر']],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'button', 'data' => ['text' => 'زر', 'url' => 'javascript:alert(1)']],
        ]));
        // Malformed block shapes.
        $this->assertFalse($this->service->validate([['type' => 'paragraph']]));
        $this->assertFalse($this->service->validate([['data' => ['text' => 'x']]]));
        $this->assertFalse($this->service->validate(['not-an-array']));
    }

    public function test_validate_rejects_non_existent_media(): void
    {
        $this->assertFalse($this->service->validate([
            ['type' => 'image', 'data' => ['media_id' => 999999]],
        ]));
        $this->assertFalse($this->service->validate([
            ['type' => 'gallery', 'data' => ['media_ids' => [$this->createMedia(), 999999]]],
        ]));
    }

    public function test_validate_accepts_existing_media(): void
    {
        $mediaId = $this->createMedia();

        $this->assertTrue($this->service->validate([
            ['type' => 'image', 'data' => ['media_id' => $mediaId]],
            ['type' => 'gallery', 'data' => ['media_ids' => [$mediaId]]],
        ]));
    }

    public function test_render_escapes_all_user_text(): void
    {
        $html = $this->service->render([
            ['type' => 'paragraph', 'data' => ['text' => '<script>alert("x")</script>']],
            ['type' => 'heading', 'data' => ['text' => '<b>عنوان</b>', 'level' => 3]],
            ['type' => 'quote', 'data' => ['text' => '"اقتباس" & <نص>', 'cite' => '<مصدر>']],
            ['type' => 'list', 'data' => ['items' => ['<img src=x onerror=alert(1)>'], 'ordered' => false]],
            ['type' => 'button', 'data' => ['text' => '<انقر>', 'url' => 'https://example.com/?a=1&b=2']],
        ]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>عنوان</b>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;عنوان&lt;/b&gt;', $html);
        $this->assertStringContainsString('&quot;اقتباس&quot; &amp; &lt;نص&gt;', $html);
        $this->assertStringContainsString('?a=1&amp;b=2', $html);
    }

    public function test_render_renders_all_eight_block_types(): void
    {
        $mediaId = $this->createMedia();

        $html = $this->service->render([
            ['type' => 'paragraph', 'data' => ['text' => 'نص الفقرة']],
            ['type' => 'heading', 'data' => ['text' => 'عنوان فرعي', 'level' => 3]],
            ['type' => 'image', 'data' => ['media_id' => $mediaId]],
            ['type' => 'quote', 'data' => ['text' => 'حكمة', 'cite' => 'حكيم']],
            ['type' => 'list', 'data' => ['items' => ['أول', 'ثانٍ'], 'ordered' => true]],
            ['type' => 'gallery', 'data' => ['media_ids' => [$mediaId]]],
            ['type' => 'button', 'data' => ['text' => 'ابدأ الآن', 'url' => '/blog']],
            ['type' => 'divider', 'data' => []],
        ]);

        $this->assertStringContainsString('<p class="cms-paragraph">نص الفقرة</p>', $html);
        $this->assertStringContainsString('<h3 class="cms-heading">عنوان فرعي</h3>', $html);
        $this->assertStringContainsString('<img src="/media/seed/test.svg"', $html);
        $this->assertStringContainsString('<blockquote class="cms-quote">', $html);
        $this->assertStringContainsString('— حكيم', $html);
        $this->assertStringContainsString('<ol class="cms-list"><li>أول</li><li>ثانٍ</li></ol>', $html);
        $this->assertStringContainsString('class="cms-gallery"', $html);
        $this->assertStringContainsString('<a class="cms-button" href="/blog">ابدأ الآن</a>', $html);
        $this->assertStringContainsString('<hr class="cms-divider">', $html);
    }

    public function test_render_skips_unknown_types_and_renders_placeholder_for_missing_media(): void
    {
        $html = $this->service->render([
            ['type' => 'video', 'data' => ['url' => 'x']],
            ['type' => 'image', 'data' => ['media_id' => 999999]],
        ]);

        $this->assertStringNotContainsString('video', $html);
        $this->assertStringContainsString('cms-image-placeholder', $html);
    }

    public function test_menu_seeder_creates_the_main_menu_with_five_items(): void
    {
        $this->seed(MenuSeeder::class);

        $menu = Menu::where('name', 'القائمة الرئيسية')->first();

        $this->assertNotNull($menu);
        $this->assertCount(5, $menu->items);
        $this->assertSame('الرئيسية', $menu->items[0]['label']);
        $this->assertSame('/', $menu->items[0]['url']);
        $this->assertSame('المدونة', $menu->items[3]['label']);
        $this->assertSame('/blog', $menu->items[3]['url']);
        $this->assertSame('تواصل معنا', $menu->items[4]['label']);
    }

    public function test_menu_sorted_items_orders_by_sort_key(): void
    {
        $menu = Menu::create([
            'name' => 'قائمة تجريبية',
            'items' => [
                ['label' => 'ثالث', 'url' => '/c', 'sort' => 3],
                ['label' => 'أول', 'url' => '/a', 'sort' => 1],
                ['label' => 'ثانٍ', 'url' => '/b', 'sort' => 2],
            ],
        ]);

        $this->assertSame(['أول', 'ثانٍ', 'ثالث'], array_column($menu->sortedItems(), 'label'));
    }

    public function test_editor_partial_renders_with_blocks_json_field_and_preview(): void
    {
        $html = view('admin.contents.editor', [
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => 'مرحبا']]],
        ])->render();

        $this->assertStringContainsString('name="blocks_json"', $html);
        $this->assertStringContainsString('id="block-editor-list"', $html);
        $this->assertStringContainsString('id="block-preview-body"', $html);
        $this->assertStringContainsString('js/block-editor.js', $html);
        $this->assertStringContainsString('مرحبا', $html);
    }

    public function test_admin_menus_routes_are_registered_and_require_auth(): void
    {
        // routes/admin-menus.php is wired by Worker 5 in bootstrap; loading it
        // here proves the file itself registers the expected routes.
        require_once base_path('routes/admin-menus.php');

        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.menus.index'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.menus.create'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.menus.store'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.menus.edit'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.menus.update'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.menus.destroy'));

        // Guest is redirected to login (auth middleware).
        $this->get('/admin/menus')->assertRedirect('/login');
    }

    protected function createMedia(): int
    {
        $user = \App\Models\User::factory()->create();

        return DB::table('media')->insertGetId([
            'user_id' => $user->id,
            'filename' => 'test.svg',
            'original_name' => 'test.svg',
            'path' => 'media/seed/test.svg',
            'mime' => 'image/svg+xml',
            'size' => 123,
            'alt' => 'صورة تجريبية',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
