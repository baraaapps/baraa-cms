<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ContentTypeTest extends CmsTestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $editor;

    protected User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->editor = User::factory()->create(['role' => 'editor']);
        $this->author = User::factory()->create(['role' => 'author']);
    }

    public function test_content_type_seeder_creates_builtin_and_service_types(): void
    {
        $this->seed(ContentTypeSeeder::class);

        $this->assertCount(3, ContentType::all());

        $page = ContentType::where('slug', 'page')->firstOrFail();
        $this->assertTrue($page->is_builtin);
        $this->assertSame('صفحة', $page->name);

        $post = ContentType::where('slug', 'post')->firstOrFail();
        $this->assertTrue($post->is_builtin);

        $service = ContentType::where('slug', 'service')->firstOrFail();
        $this->assertFalse($service->is_builtin);
        $this->assertSame('خدمة', $service->name);

        $keys = collect($service->fieldDefinitions())->pluck('key')->all();
        $this->assertSame(['icon', 'price_from', 'duration', 'featured'], $keys);

        $featured = $service->fieldDefinition('featured');
        $this->assertSame('select', $featured['type']);
        $this->assertSame(['نعم', 'لا'], $featured['options']);
    }

    public function test_taxonomy_seeder_creates_categories_and_tags(): void
    {
        $this->seed(TaxonomySeeder::class);

        $this->assertSame(
            ['أخبار', 'مقالات', 'تقنية', 'تصميم'],
            Category::orderBy('sort_order')->pluck('name')->all()
        );
        $this->assertSame('أخبار', Category::where('slug', 'أخبار')->firstOrFail()->name);

        $this->assertSame(
            ['براعة', 'لارافيل', 'تصميم عربي', 'تجارة إلكترونية', 'تحسين محركات البحث'],
            Tag::orderBy('id')->pluck('name')->all()
        );
        $this->assertSame('تصميم عربي', Tag::where('slug', 'تصميم-عربي')->firstOrFail()->name);
    }

    public function test_content_seeder_creates_pages_posts_and_services(): void
    {
        $this->seed(ContentSeeder::class);

        // Pages: الرئيسية، عن الشركة، خدماتنا، تواصل معنا + child تصميم المواقع.
        $pages = Content::ofType('page')->get();
        $this->assertCount(5, $pages);
        $this->assertTrue($pages->every(fn (Content $c) => $c->status === Content::STATUS_PUBLISHED));

        $servicesPage = Content::where('slug', 'خدماتنا')->firstOrFail();
        $child = Content::where('slug', 'تصميم-المواقع')->firstOrFail();
        $this->assertSame($servicesPage->id, $child->parent_id);

        // Posts: 6 published + 1 draft + 1 in review.
        $posts = Content::ofType('post')->get();
        $this->assertCount(8, $posts);
        $this->assertCount(6, $posts->where('status', Content::STATUS_PUBLISHED));
        $this->assertCount(1, $posts->where('status', Content::STATUS_DRAFT));
        $this->assertCount(1, $posts->where('status', Content::STATUS_REVIEW));

        // Slugs the CommentSeeder (Worker 4) looks up must exist.
        foreach (['كيف-تبني-متجرك-الإلكتروني-الأول', 'أساسيات-تحسين-محركات-البحث-بالعربية', 'دليل-المبتدئين-إلى-لارافيل', 'لماذا-التصميم-العربي-يحتاج-هوية-خاصة'] as $slug) {
            $this->assertTrue(Content::where('slug', $slug)->exists(), "missing seeded post: $slug");
        }

        // Every published post carries real Arabic blocks.
        $firstPost = Content::where('slug', 'كيف-تبني-متجرك-الإلكتروني-الأول')->firstOrFail();
        $this->assertGreaterThanOrEqual(3, count($firstPost->blocks));
        $this->assertContains('heading', collect($firstPost->blocks)->pluck('type')->all());
        $this->assertContains('quote', collect($firstPost->blocks)->pluck('type')->all());

        // Services with custom field values.
        $services = Content::ofType('service')->get();
        $this->assertCount(3, $services);
        $design = Content::where('slug', 'تصميم-مواقع')->firstOrFail();
        $this->assertSame(2500, $design->customValue('price_from'));
        $this->assertSame('2-3 أسابيع', $design->customValue('duration'));
        $this->assertSame('نعم', $design->customValue('featured'));

        // Home page blocks include hero heading + button.
        $home = Content::where('slug', 'الرئيسية')->firstOrFail();
        $homeTypes = collect($home->blocks)->pluck('type')->all();
        $this->assertContains('heading', $homeTypes);
        $this->assertContains('button', $homeTypes);
    }

    public function test_content_seeder_is_idempotent(): void
    {
        $this->seed(ContentSeeder::class);
        $this->seed(ContentSeeder::class);

        $this->assertCount(5, Content::ofType('page')->get());
        $this->assertCount(8, Content::ofType('post')->get());
        $this->assertCount(3, Content::ofType('service')->get());
    }

    public function test_custom_field_values_round_trip(): void
    {
        $this->seed(ContentTypeSeeder::class);
        $service = app(ContentService::class);

        $content = $service->create([
            'title' => 'خدمة اختبار',
            'type' => 'service',
            'data' => ['icon' => '🚀', 'price_from' => 999, 'duration' => 'أسبوع', 'featured' => 'لا'],
        ], $this->admin);

        $fresh = $content->fresh();
        $this->assertSame('🚀', $fresh->customValue('icon'));
        $this->assertSame(999, $fresh->customValue('price_from'));
        $this->assertSame('أسبوع', $fresh->customValue('duration'));
        $this->assertSame('لا', $fresh->customValue('featured'));

        $service->update($fresh, ['data' => ['icon' => '⭐', 'price_from' => 1500, 'duration' => 'أسبوعان', 'featured' => 'نعم']]);
        $updated = $fresh->fresh();
        $this->assertSame('⭐', $updated->customValue('icon'));
        $this->assertSame(1500, $updated->customValue('price_from'));
        $this->assertSame('نعم', $updated->customValue('featured'));
    }

    public function test_categories_and_tags_attach_on_create(): void
    {
        $this->seed([ContentTypeSeeder::class, TaxonomySeeder::class]);
        $service = app(ContentService::class);

        $category = Category::where('slug', 'تقنية')->firstOrFail();
        $tag = Tag::where('slug', 'لارافيل')->firstOrFail();

        $content = $service->create([
            'title' => 'مقال مصنّف',
            'type' => 'post',
            'categories' => [$category->id],
            'tags' => [$tag->id],
        ], $this->author);

        $this->assertTrue($content->fresh()->categories->contains($category->id));
        $this->assertTrue($content->fresh()->tags->contains($tag->id));
        $this->assertTrue($category->fresh()->contents->contains($content->id));
    }

    public function test_types_index_requires_editor_or_admin(): void
    {
        $this->seed(ContentTypeSeeder::class);

        $this->actingAs($this->author)
            ->get(route('admin.types.index'))
            ->assertForbidden();

        $this->actingAs($this->editor)
            ->get(route('admin.types.index'))
            ->assertOk()
            ->assertSee('خدمة');
    }

    public function test_admin_can_create_content_type_but_editor_cannot(): void
    {
        $this->seed(ContentTypeSeeder::class);

        $this->actingAs($this->editor)
            ->post(route('admin.types.store'), ['name' => 'فعالية'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('admin.types.store'), [
                'name' => 'فعالية',
                'description' => 'فعاليات الشركة.',
                'fields' => [
                    ['key' => 'location', 'label' => 'المكان', 'type' => 'text'],
                    ['key' => 'date', 'label' => 'التاريخ', 'type' => 'text'],
                ],
            ])
            ->assertRedirect(route('admin.types.index'));

        $type = ContentType::where('slug', 'فعالية')->firstOrFail();
        $this->assertFalse($type->is_builtin);
        $this->assertSame(['location', 'date'], collect($type->fieldDefinitions())->pluck('key')->all());
    }

    public function test_categories_and_tags_index_pages_render(): void
    {
        $this->seed(TaxonomySeeder::class);

        $this->actingAs($this->editor)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('تقنية');

        $this->actingAs($this->editor)
            ->get(route('admin.tags.index'))
            ->assertOk()
            ->assertSee('لارافيل');
    }

    public function test_editor_can_create_category_and_tag(): void
    {
        $this->seed(TaxonomySeeder::class);

        $this->actingAs($this->editor)
            ->post(route('admin.categories.store'), ['name' => 'أعمال'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertTrue(Category::where('slug', 'أعمال')->exists());

        $this->actingAs($this->editor)
            ->post(route('admin.tags.store'), ['name' => 'ذكاء اصطناعي'])
            ->assertRedirect(route('admin.tags.index'));
        $this->assertTrue(Tag::where('slug', 'ذكاء-اصطناعي')->exists());
    }

    public function test_content_create_page_renders_with_block_editor(): void
    {
        $this->seed(ContentTypeSeeder::class);

        $this->actingAs($this->editor)
            ->get(route('admin.contents.create'))
            ->assertOk()
            ->assertSee('block-editor')
            ->assertSee('كتل المحتوى');
    }

    public function test_store_content_via_http_with_blocks_json(): void
    {
        $this->seed([ContentTypeSeeder::class, TaxonomySeeder::class]);
        $type = ContentType::where('slug', 'post')->firstOrFail();

        $this->actingAs($this->author)
            ->post(route('admin.contents.store'), [
                'content_type_id' => $type->id,
                'title' => 'مقال عبر النموذج',
                'excerpt' => 'مقتطف.',
                'blocks_json' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'عنوان', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'فقرة.']],
                ], JSON_UNESCAPED_UNICODE),
                'categories' => [Category::first()->id],
            ])
            ->assertRedirect();

        $content = Content::where('slug', 'مقال-عبر-النموذج')->firstOrFail();
        $this->assertSame($this->author->id, $content->author_id);
        $this->assertCount(2, $content->blocks);
        $this->assertSame('مقال عبر النموذج', $content->title);
    }
}
