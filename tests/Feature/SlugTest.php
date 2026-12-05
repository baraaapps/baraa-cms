<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\ContentType;
use App\Models\User;
use App\Services\ContentService;
use App\Services\SlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SlugTest extends CmsTestCase
{
    use RefreshDatabase;

    protected SlugService $slugs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->slugs = app(SlugService::class);

        ContentType::create(['name' => 'مقال', 'slug' => 'post', 'is_builtin' => true]);
        ContentType::create(['name' => 'صفحة', 'slug' => 'page', 'is_builtin' => true]);
    }

    public function test_arabic_slug_is_preserved(): void
    {
        $slug = $this->slugs->make('كيف تبني متجرك الإلكتروني الأول');

        $this->assertSame('كيف-تبني-متجرك-الإلكتروني-الأول', $slug);
    }

    public function test_latin_is_lowercased_and_whitespace_collapses(): void
    {
        $this->assertSame('hello-world', $this->slugs->make('Hello   World'));
        $this->assertSame('laravel-12', $this->slugs->make('Laravel  12'));
    }

    public function test_punctuation_and_symbols_are_stripped(): void
    {
        $this->assertSame('مرحبا-كيف-الحال', $this->slugs->make('مرحباً! كيف الحال؟'));
        $this->assertSame('تصميم-مواقع', $this->slugs->make('  تصميم @ # مواقع  '));
    }

    public function test_duplicate_titles_get_numbered_suffix_within_same_type(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $service = app(ContentService::class);

        $first = $service->create(['title' => 'مقال تجريبي', 'type' => 'post'], $author);
        $second = $service->create(['title' => 'مقال تجريبي', 'type' => 'post'], $author);
        $third = $service->create(['title' => 'مقال تجريبي', 'type' => 'post'], $author);

        $this->assertSame('مقال-تجريبي', $first->slug);
        $this->assertSame('مقال-تجريبي-2', $second->slug);
        $this->assertSame('مقال-تجريبي-3', $third->slug);
    }

    public function test_same_slug_is_allowed_in_a_different_type(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $service = app(ContentService::class);

        $post = $service->create(['title' => 'خدماتنا', 'type' => 'post'], $author);
        $page = $service->create(['title' => 'خدماتنا', 'type' => 'page'], $author);

        $this->assertSame('خدماتنا', $post->slug);
        $this->assertSame('خدماتنا', $page->slug);
    }

    public function test_exclude_id_keeps_own_slug_on_update(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $service = app(ContentService::class);

        $content = $service->create(['title' => 'مقال تجريبي', 'type' => 'post'], $author);

        $slug = $this->slugs->make('مقال تجريبي', 'post', $content->id);

        $this->assertSame('مقال-تجريبي', $slug);
    }

    public function test_empty_title_falls_back_to_content_id(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $service = app(ContentService::class);

        $content = $service->create(['title' => '!!!', 'type' => 'post'], $author);

        $this->assertSame('content-'.$content->id, $content->slug);
    }

    public function test_slugify_static_helper(): void
    {
        $this->assertSame('', SlugService::slugify('!!!'));
        $this->assertSame('أخبار-تقنية', SlugService::slugify('أخبار تقنية'));
    }
}
