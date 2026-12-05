<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CmsTestSupport;
use Tests\TestCase;

class PublicThemeTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;
    protected ContentType $postType;
    protected ContentType $pageType;
    protected ContentType $serviceType;
    protected Category $category;
    protected Tag $tag;

    protected function setUp(): void
    {
        CmsTestSupport::aliasStubModels();

        parent::setUp();

        CmsTestSupport::createStubTables();
        $this->seed(MenuSeeder::class);

        $this->author = User::factory()->create(['name' => 'كاتب تجريبي']);

        $this->postType = ContentType::create([
            'name' => 'مقال', 'slug' => 'post', 'is_builtin' => true,
        ]);
        $this->pageType = ContentType::create([
            'name' => 'صفحة', 'slug' => 'page', 'is_builtin' => true,
        ]);
        $this->serviceType = ContentType::create([
            'name' => 'خدمة', 'slug' => 'service', 'is_builtin' => false,
            'fields' => [
                ['key' => 'icon', 'label' => 'الأيقونة', 'type' => 'text', 'required' => false],
                ['key' => 'price_from', 'label' => 'السعر يبدأ من', 'type' => 'number', 'required' => false],
                ['key' => 'duration', 'label' => 'المدة', 'type' => 'text', 'required' => false],
                ['key' => 'featured', 'label' => 'مميزة', 'type' => 'select', 'required' => false, 'options' => ['نعم', 'لا']],
            ],
        ]);

        $this->category = Category::create(['name' => 'تقنية', 'slug' => 'تقنية']);
        $this->tag = Tag::create(['name' => 'لارافيل', 'slug' => 'لارافيل']);

        $this->makePost('كيف تبني متجرك الإلكتروني الأول', 'كيف-تبني-متجرك-الإلكتروني-الأول', 'published');
        $this->makePost('أساسيات تحسين محركات البحث بالعربية', 'أساسيات-تحسين-محركات-البحث-بالعربية', 'published');
        $this->makePost('مسودة لم تنشر بعد', 'مسودة-لم-تنشر-بعد', 'draft');
        $this->makePost('قيد المراجعة', 'قيد-المراجعة', 'review');

        Content::create([
            'content_type_id' => $this->pageType->id,
            'author_id' => $this->author->id,
            'title' => 'عن الشركة',
            'slug' => 'عن-الشركة',
            'excerpt' => 'نبذة عن شركة براعة.',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'من نحن', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'شركة براعة تبني مواقع عربية مميزة.']],
            ],
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        Content::create([
            'content_type_id' => $this->pageType->id,
            'author_id' => $this->author->id,
            'title' => 'صفحة مسودة',
            'slug' => 'صفحة-مسودة',
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => 'مسودة']]],
            'status' => 'draft',
        ]);

        Content::create([
            'content_type_id' => $this->serviceType->id,
            'author_id' => $this->author->id,
            'title' => 'تصميم مواقع',
            'slug' => 'تصميم-مواقع',
            'excerpt' => 'نصمم مواقع عربية بهوية خاصة.',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'لماذا نحن؟', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'تصميم احترافي وسريع.']],
            ],
            'data' => ['price_from' => 1500, 'duration' => 'أسبوعان', 'featured' => 'نعم'],
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_home_returns_200_with_latest_posts_and_services(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('كيف تبني متجرك الإلكتروني الأول');
        $response->assertSee('أساسيات تحسين محركات البحث بالعربية');
        $response->assertSee('تصميم مواقع');
        $response->assertSee('براعة');
        $response->assertDontSee('مسودة لم تنشر بعد');
    }

    public function test_blog_lists_only_published_posts(): void
    {
        $response = $this->get('/blog');

        $response->assertOk();
        $response->assertSee('كيف تبني متجرك الإلكتروني الأول');
        $response->assertDontSee('مسودة لم تنشر بعد');
        $response->assertDontSee('قيد المراجعة');
    }

    public function test_blog_search_filters_by_title(): void
    {
        $response = $this->get('/blog?search=متجرك');

        $response->assertOk();
        $response->assertSee('كيف تبني متجرك الإلكتروني الأول');
        $response->assertDontSee('أساسيات تحسين محركات البحث بالعربية');
    }

    public function test_published_post_returns_200_with_rendered_blocks_and_comments(): void
    {
        $post = Content::where('slug', 'كيف-تبني-متجرك-الإلكتروني-الأول')->first();

        \App\Models\Comment::create([
            'content_id' => $post->id,
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
            'body' => 'مقال مفيد جداً، شكراً.',
            'status' => 'approved',
        ]);
        \App\Models\Comment::create([
            'content_id' => $post->id,
            'author_name' => 'مخفي',
            'author_email' => 'hidden@example.com',
            'body' => 'تعليق بانتظار المراجعة.',
            'status' => 'pending',
        ]);

        $response = $this->get('/blog/كيف-تبني-متجرك-الإلكتروني-الأول');

        $response->assertOk();
        $response->assertSee('كيف تبني متجرك الإلكتروني الأول');
        $response->assertSee('مقدمة المقال'); // heading block rendered
        $response->assertSee('مقال مفيد جداً، شكراً.');
        $response->assertDontSee('تعليق بانتظار المراجعة.');
        $response->assertSee('تقنية'); // category chip
        $response->assertSee('لارافيل'); // tag chip
    }

    public function test_draft_and_review_posts_return_404(): void
    {
        $this->get('/blog/مسودة-لم-تنشر-بعد')->assertNotFound();
        $this->get('/blog/قيد-المراجعة')->assertNotFound();
        $this->get('/blog/غير-موجود')->assertNotFound();
    }

    public function test_published_page_returns_200_and_draft_page_returns_404(): void
    {
        $this->get('/عن-الشركة')
            ->assertOk()
            ->assertSee('عن الشركة')
            ->assertSee('شركة براعة تبني مواقع عربية مميزة.');

        $this->get('/صفحة-مسودة')->assertNotFound();
    }

    public function test_category_page_filters_posts_by_category(): void
    {
        $response = $this->get('/category/تقنية');

        $response->assertOk();
        $response->assertSee('تقنية');
        $response->assertSee('كيف تبني متجرك الإلكتروني الأول');
        $response->assertDontSee('مسودة لم تنشر بعد');

        $this->get('/category/غير-موجود')->assertNotFound();
    }

    public function test_tag_page_filters_posts_by_tag(): void
    {
        $response = $this->get('/tag/لارافيل');

        $response->assertOk();
        $response->assertSee('لارافيل');
        $response->assertSee('كيف تبني متجرك الإلكتروني الأول');

        $this->get('/tag/غير-موجود')->assertNotFound();
    }

    public function test_service_page_returns_200_for_published_service(): void
    {
        $response = $this->get('/services/تصميم-مواقع');

        $response->assertOk();
        $response->assertSee('تصميم مواقع');
        $response->assertSee('لماذا نحن؟');
        $response->assertSee('1500');
        $response->assertSee('أسبوعان');
    }

    public function test_home_shows_main_menu_from_database(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('الرئيسية');
        $response->assertSee('عن الشركة');
        $response->assertSee('خدماتنا');
        $response->assertSee('المدونة');
        $response->assertSee('تواصل معنا');
    }

    public function test_scheduled_post_with_past_publish_date_is_visible(): void
    {
        $this->makePost('مقال مجدول منشور', 'مقال-مجدول-منشور', 'scheduled', now()->subHour());

        $this->get('/blog/مقال-مجدول-منشور')->assertOk();
    }

    public function test_scheduled_post_with_future_publish_date_returns_404(): void
    {
        $this->makePost('مقال مجدول مستقبلي', 'مقال-مجدول-مستقبلي', 'scheduled', now()->addDay());

        $this->get('/blog/مقال-مجدول-مستقبلي')->assertNotFound();
    }

    protected function makePost(string $title, string $slug, string $status, $publishedAt = null): Content
    {
        $post = Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => $title,
            'slug' => $slug,
            'excerpt' => 'مقتطف قصير عن '.$title,
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'مقدمة المقال', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'هذا نص المقال عن '.$title]],
                ['type' => 'quote', 'data' => ['text' => 'اقتباس مهم', 'cite' => 'كاتب']],
                ['type' => 'list', 'data' => ['items' => ['نقطة أولى', 'نقطة ثانية'], 'ordered' => false]],
            ],
            'status' => $status,
            'published_at' => $publishedAt ?? ($status === 'published' ? now()->subDay() : null),
        ]);

        $post->categories()->attach($this->category->id);
        $post->tags()->attach($this->tag->id);

        return $post;
    }
}
