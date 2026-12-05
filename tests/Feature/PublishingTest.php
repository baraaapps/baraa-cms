<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\ContentType;
use App\Models\User;
use App\Services\ContentService;
use Carbon\Carbon;
use Database\Seeders\ContentTypeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

class PublishingTest extends CmsTestCase
{
    use RefreshDatabase;

    protected ContentService $service;

    protected User $admin;

    protected User $editor;

    protected User $author;

    protected User $otherAuthor;

    protected ContentType $postType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentTypeSeeder::class);
        $this->service = app(ContentService::class);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->editor = User::factory()->create(['role' => 'editor']);
        $this->author = User::factory()->create(['role' => 'author']);
        $this->otherAuthor = User::factory()->create(['role' => 'author']);
        $this->postType = ContentType::where('slug', 'post')->firstOrFail();
    }

    protected function makeDraft(User $author = null, string $title = 'مسودة للاختبار'): Content
    {
        return $this->service->create([
            'title' => $title,
            'type' => 'post',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'عنوان', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'فقرة تجريبية.']],
            ],
        ], $author ?? $this->author);
    }

    public function test_author_can_submit_own_draft_for_review(): void
    {
        $content = $this->makeDraft();

        $this->service->submitForReview($content, $this->author);

        $this->assertSame(Content::STATUS_REVIEW, $content->fresh()->status);
    }

    public function test_author_cannot_submit_someone_elses_draft(): void
    {
        $content = $this->makeDraft($this->otherAuthor);

        $this->expectException(AuthorizationException::class);

        $this->service->submitForReview($content, $this->author);
    }

    public function test_editor_can_publish_a_reviewed_content(): void
    {
        $content = $this->makeDraft();
        $this->service->submitForReview($content, $this->author);

        $this->service->publish($content, $this->editor);

        $fresh = $content->fresh();
        $this->assertSame(Content::STATUS_PUBLISHED, $fresh->status);
        $this->assertNotNull($fresh->published_at);
        $this->assertTrue($fresh->isPublished());
    }

    public function test_author_cannot_publish(): void
    {
        $content = $this->makeDraft();

        $this->expectException(AuthorizationException::class);

        $this->service->publish($content, $this->author);
    }

    public function test_draft_review_published_transitions_via_http(): void
    {
        $content = $this->makeDraft();

        // Author submits for review.
        $this->actingAs($this->author)
            ->post(route('admin.contents.submit', $content))
            ->assertRedirect();

        $this->assertSame(Content::STATUS_REVIEW, $content->fresh()->status);

        // Author tries to publish: forbidden.
        $this->actingAs($this->author)
            ->post(route('admin.contents.publish', $content))
            ->assertForbidden();

        // Editor publishes.
        $this->actingAs($this->editor)
            ->post(route('admin.contents.publish', $content))
            ->assertRedirect();

        $this->assertSame(Content::STATUS_PUBLISHED, $content->fresh()->status);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.contents.index'))->assertRedirect(route('login'));
    }

    public function test_author_index_shows_only_own_content(): void
    {
        $mine = $this->makeDraft($this->author, 'مسودتي الخاصة');
        $this->makeDraft($this->otherAuthor, 'مسودة كاتب آخر');

        $response = $this->actingAs($this->author)->get(route('admin.contents.index'));

        $response->assertOk();
        $response->assertSee('مسودتي الخاصة');
        $response->assertDontSee('مسودة كاتب آخر');
    }

    public function test_author_cannot_edit_others_content(): void
    {
        $content = $this->makeDraft($this->otherAuthor);

        $this->actingAs($this->author)
            ->get(route('admin.contents.edit', $content))
            ->assertForbidden();
    }

    public function test_scheduling_and_publish_scheduled_command(): void
    {
        $content = $this->makeDraft();
        $at = Carbon::now()->addHour();

        $this->service->schedule($content, $this->editor, $at);

        $fresh = $content->fresh();
        $this->assertSame(Content::STATUS_SCHEDULED, $fresh->status);
        $this->assertSame($at->format('Y-m-d H:i'), $fresh->published_at->format('Y-m-d H:i'));
        $this->assertFalse($fresh->isPublished());

        // Not due yet: the command leaves it scheduled.
        Artisan::call('cms:publish-scheduled');
        $this->assertSame(Content::STATUS_SCHEDULED, $content->fresh()->status);

        // Move the publish time to the past and run again.
        $content->update(['published_at' => now()->subMinute(), 'scheduled_at' => now()->subMinute()]);
        $exit = Artisan::call('cms:publish-scheduled');

        $this->assertSame(0, $exit);
        $this->assertSame(Content::STATUS_PUBLISHED, $content->fresh()->status);
    }

    public function test_published_scope_treats_due_scheduled_as_published(): void
    {
        $due = $this->makeDraft();
        $due->update([
            'status' => Content::STATUS_SCHEDULED,
            'published_at' => now()->subMinute(),
        ]);

        $future = $this->makeDraft();
        $future->update([
            'status' => Content::STATUS_SCHEDULED,
            'published_at' => now()->addDay(),
        ]);

        $published = Content::published()->pluck('id')->all();

        $this->assertContains($due->id, $published);
        $this->assertNotContains($future->id, $published);
        $this->assertTrue($due->fresh()->isPublished());
        $this->assertFalse($future->fresh()->isPublished());
    }

    public function test_update_writes_revision_snapshot_and_restore_works(): void
    {
        $content = $this->makeDraft();

        $this->service->update($content, [
            'title' => 'عنوان جديد',
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => 'نص جديد.']]],
        ]);

        $this->assertSame('عنوان جديد', $content->fresh()->title);
        $this->assertCount(1, $content->fresh()->revisions);
        $this->assertSame('مسودة للاختبار', $content->fresh()->revisions->first()->title);

        // A second change snapshots the intermediate state too.
        $this->service->update($content, ['title' => 'عنوان أحدث']);
        $this->assertCount(2, $content->fresh()->revisions);

        // Restore the first revision (original title).
        $firstRevision = $content->fresh()->revisions()->oldest()->first();
        $this->service->restoreRevision($content->fresh(), $firstRevision, $this->editor);

        $restored = $content->fresh();
        $this->assertSame('مسودة للاختبار', $restored->title);
        $this->assertSame('فقرة تجريبية.', $restored->blocks[1]['data']['text']);
        // Restoring itself snapshots the pre-restore state.
        $this->assertCount(3, $restored->revisions);
    }

    public function test_update_without_meaningful_change_writes_no_revision(): void
    {
        $content = $this->makeDraft();

        $this->service->update($content, ['excerpt' => 'مقتطف فقط']);

        $this->assertSame('مقتطف فقط', $content->fresh()->excerpt);
        $this->assertCount(0, $content->fresh()->revisions);
    }

    public function test_author_cannot_restore_revision_of_others_content(): void
    {
        $content = $this->makeDraft($this->otherAuthor);
        $this->service->update($content, ['title' => 'عنوان جديد']);
        $revision = $content->fresh()->revisions->first();

        $this->expectException(AuthorizationException::class);

        $this->service->restoreRevision($content->fresh(), $revision, $this->author);
    }

    public function test_status_labels_are_arabic(): void
    {
        $content = $this->makeDraft();

        $this->assertSame('مسودة', $content->statusLabel());

        $content->status = Content::STATUS_REVIEW;
        $this->assertSame('قيد المراجعة', $content->statusLabel());

        $content->status = Content::STATUS_SCHEDULED;
        $this->assertSame('مجدول', $content->statusLabel());

        $content->status = Content::STATUS_PUBLISHED;
        $this->assertSame('منشور', $content->statusLabel());
    }

    public function test_public_urls_by_type(): void
    {
        $post = $this->makeDraft();
        $this->assertSame('/blog/'.$post->slug, $post->url());

        $page = $this->service->create(['title' => 'عن الشركة', 'type' => 'page'], $this->admin);
        $this->assertSame('/عن-الشركة', $page->url());

        $service = $this->service->create(['title' => 'تصميم مواقع', 'type' => 'service'], $this->admin);
        $this->assertSame('/service/'.$service->slug, $service->url());
    }
}
