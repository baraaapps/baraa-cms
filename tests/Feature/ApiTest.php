<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;
    protected ContentType $postType;
    protected ContentType $pageType;
    protected Category $category;
    protected Tag $tag;
    protected Content $publishedPost;
    protected Content $draftPost;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create(['role' => 'author']);

        $this->postType = ContentType::create(['name' => 'مقال', 'slug' => 'post', 'is_builtin' => true]);
        $this->pageType = ContentType::create(['name' => 'صفحة', 'slug' => 'page', 'is_builtin' => true]);

        $this->category = Category::create(['name' => 'أخبار', 'slug' => 'أخبار']);
        $this->tag = Tag::create(['name' => 'براعة', 'slug' => 'براعة']);

        $this->publishedPost = Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => 'كيف تبني متجرك الإلكتروني الأول',
            'slug' => 'كيف-تبني-متجرك-الإلكتروني-الأول',
            'excerpt' => 'دليل عملي لبناء متجرك الأول.',
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => 'نص المقال.']]],
            'data' => [],
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $this->publishedPost->categories()->attach($this->category->id);
        $this->publishedPost->tags()->attach($this->tag->id);

        Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => 'أساسيات تحسين محركات البحث بالعربية',
            'slug' => 'أساسيات-تحسين-محركات-البحث-بالعربية',
            'excerpt' => 'تعلم أساسيات السيو.',
            'blocks' => [],
            'data' => [],
            'status' => 'published',
            'published_at' => now()->subDays(2),
        ]);

        // Scheduled in the past counts as published (belt and braces).
        Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => 'مقال مجدول وصل وقته',
            'slug' => 'مقال-مجدول-وصل-وقته',
            'blocks' => [],
            'data' => [],
            'status' => 'scheduled',
            'published_at' => now()->subHour(),
        ]);

        // Scheduled in the future stays hidden from the public API.
        Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => 'مقال مجدول للمستقبل',
            'slug' => 'مقال-مجدول-للمستقبل',
            'blocks' => [],
            'data' => [],
            'status' => 'scheduled',
            'published_at' => now()->addDays(5),
        ]);

        $this->draftPost = Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => 'مسودة غير منشورة',
            'slug' => 'مسودة-غير-منشورة',
            'blocks' => [],
            'data' => [],
            'status' => 'draft',
        ]);

        Content::create([
            'content_type_id' => $this->postType->id,
            'author_id' => $this->author->id,
            'title' => 'مقال قيد المراجعة',
            'slug' => 'مقال-قيد-المراجعة',
            'blocks' => [],
            'data' => [],
            'status' => 'review',
        ]);

        Content::create([
            'content_type_id' => $this->pageType->id,
            'author_id' => $this->author->id,
            'title' => 'عن الشركة',
            'slug' => 'عن-الشركة',
            'blocks' => [],
            'data' => [],
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        Media::create([
            'user_id' => $this->author->id,
            'filename' => 'test.svg',
            'original_name' => 'test.svg',
            'path' => 'media/seed/test.svg',
            'mime' => 'image/svg+xml',
            'size' => 512,
            'alt' => 'صورة اختبار',
        ]);
    }

    public function test_public_posts_index_returns_only_published(): void
    {
        $response = $this->getJson('/api/v1/posts');

        $response->assertOk();
        $titles = collect($response->json('data'))->pluck('title')->all();

        $this->assertContains('كيف تبني متجرك الإلكتروني الأول', $titles);
        $this->assertContains('أساسيات تحسين محركات البحث بالعربية', $titles);
        $this->assertContains('مقال مجدول وصل وقته', $titles);
        $this->assertNotContains('مسودة غير منشورة', $titles);
        $this->assertNotContains('مقال قيد المراجعة', $titles);
        $this->assertNotContains('مقال مجدول للمستقبل', $titles);
        $this->assertNotContains('عن الشركة', $titles); // a page, not a post

        $response->assertJsonStructure([
            'data' => [['id', 'title', 'slug', 'type', 'status', 'excerpt', 'blocks', 'data', 'published_at', 'author', 'categories', 'tags']],
            'meta' => ['total', 'per_page', 'current_page'],
        ]);
        $this->assertSame(3, $response->json('meta.total'));
    }

    public function test_posts_pagination_meta(): void
    {
        $response = $this->getJson('/api/v1/posts?per_page=2');

        $response->assertOk();
        $this->assertSame(3, $response->json('meta.total'));
        $this->assertSame(2, $response->json('meta.per_page'));
        $this->assertSame(1, $response->json('meta.current_page'));
        $this->assertCount(2, $response->json('data'));
    }

    public function test_contents_filter_by_type_category_slug_search_and_tag(): void
    {
        $this->getJson('/api/v1/contents?type=page')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'عن الشركة');

        $this->getJson('/api/v1/contents?category=أخبار')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'كيف تبني متجرك الإلكتروني الأول');

        $this->getJson('/api/v1/contents?slug=عن-الشركة')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'page');

        $this->getJson('/api/v1/posts?search=محركات البحث')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'أساسيات تحسين محركات البحث بالعربية');

        $this->getJson('/api/v1/posts?tag=براعة')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'كيف تبني متجرك الإلكتروني الأول');
    }

    public function test_pages_index_returns_only_pages(): void
    {
        $this->getJson('/api/v1/pages')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'page');
    }

    public function test_show_published_post_returns_full_shape(): void
    {
        $response = $this->getJson('/api/v1/posts/كيف-تبني-متجرك-الإلكتروني-الأول');

        $response->assertOk();
        $response->assertJsonPath('data.title', 'كيف تبني متجرك الإلكتروني الأول');
        $response->assertJsonPath('data.type', 'post');
        $response->assertJsonPath('data.status', 'published');
        $response->assertJsonPath('data.author.name', $this->author->name);
        $response->assertJsonPath('data.categories.0.slug', 'أخبار');
        $response->assertJsonPath('data.tags.0.slug', 'براعة');
        $this->assertSame('دليل عملي لبناء متجرك الأول.', $response->json('data.excerpt'));
    }

    public function test_show_draft_returns_404_without_token(): void
    {
        $this->getJson('/api/v1/posts/مسودة-غير-منشورة')->assertNotFound();
        $this->getJson('/api/v1/contents/مسودة-غير-منشورة')->assertNotFound();
    }

    public function test_draft_visible_with_editor_token_and_include_drafts(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        [, $plain] = ApiToken::createToken($editor, 'editor token', []);

        // Token alone (no include_drafts) still hides drafts.
        $this->getJson('/api/v1/posts', ['Authorization' => 'Bearer ' . $plain])
            ->assertOk()
            ->assertJsonMissing(['title' => 'مسودة غير منشورة']);

        // Token + include_drafts=1 reveals drafts, review and future-scheduled.
        $response = $this->getJson('/api/v1/posts?include_drafts=1', ['Authorization' => 'Bearer ' . $plain]);
        $response->assertOk();
        $titles = collect($response->json('data'))->pluck('title')->all();
        $this->assertContains('مسودة غير منشورة', $titles);
        $this->assertContains('مقال قيد المراجعة', $titles);
        $this->assertContains('مقال مجدول للمستقبل', $titles);
        $this->assertSame(6, $response->json('meta.total'));
    }

    public function test_draft_visible_with_ability_token_for_author_user(): void
    {
        [, $plain] = ApiToken::createToken($this->author, 'author token', ['content.view_drafts']);

        $this->getJson('/api/v1/posts/مسودة-غير-منشورة?include_drafts=1', ['Authorization' => 'Bearer ' . $plain])
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');
    }

    public function test_invalid_token_is_ignored_and_public_data_still_returned(): void
    {
        $response = $this->getJson('/api/v1/posts?include_drafts=1', ['Authorization' => 'Bearer cms_invalidtokenvalue']);

        $response->assertOk();
        $titles = collect($response->json('data'))->pluck('title')->all();
        $this->assertContains('كيف تبني متجرك الإلكتروني الأول', $titles);
        $this->assertNotContains('مسودة غير منشورة', $titles);
    }

    public function test_media_categories_and_tags_endpoints(): void
    {
        $this->getJson('/api/v1/media')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.url', '/media/seed/test.svg')
            ->assertJsonStructure(['meta' => ['total', 'per_page', 'current_page']]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'أخبار')
            ->assertJsonPath('data.0.contents_count', 1);

        $this->getJson('/api/v1/tags')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'براعة')
            ->assertJsonPath('data.0.contents_count', 1);
    }
}
