<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase, Worker4TestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->worker4SetUp();
    }

    protected function tearDown(): void
    {
        $this->worker4TearDown();
        parent::tearDown();
    }

    public function test_role_helpers_and_can_publish(): void
    {
        $admin = $this->makeUser('admin');
        $editor = $this->makeUser('editor');
        $author = $this->makeUser('author');

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($editor->isEditor());
        $this->assertTrue($author->isAuthor());

        $this->assertTrue($admin->canPublish());
        $this->assertTrue($editor->canPublish());
        $this->assertFalse($author->canPublish());
    }

    public function test_can_edit_content_rules(): void
    {
        if (! class_exists(Content::class)) {
            $this->markTestSkipped('Content model (Worker 1) not merged yet.');
        }

        $author = $this->makeUser('author');
        $otherAuthor = $this->makeUser('author');
        $editor = $this->makeUser('editor');

        $ownDraftId = $this->makeContent(['author_id' => $author->id, 'status' => 'draft', 'published_at' => null]);
        $ownPublishedId = $this->makeContent(['author_id' => $author->id, 'status' => 'published']);
        $othersDraftId = $this->makeContent(['author_id' => $otherAuthor->id, 'status' => 'draft', 'published_at' => null]);

        $ownDraft = Content::findOrFail($ownDraftId);
        $ownPublished = Content::findOrFail($ownPublishedId);
        $othersDraft = Content::findOrFail($othersDraftId);

        // Author: own draft yes, own published no, others' content no.
        $this->assertTrue($author->canEditContent($ownDraft));
        $this->assertFalse($author->canEditContent($ownPublished));
        $this->assertFalse($author->canEditContent($othersDraft));

        // Editor: any content.
        $this->assertTrue($editor->canEditContent($othersDraft));
        $this->assertTrue($editor->canEditContent($ownPublished));
    }

    public function test_users_page_is_admin_only(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('author'))->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->makeUser('editor'))->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get(route('admin.users.index'))->assertOk();
    }

    public function test_settings_page_is_admin_only(): void
    {
        $this->get(route('admin.settings'))->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('author'))->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($this->makeUser('editor'))->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get(route('admin.settings'))->assertOk();
    }

    public function test_admin_can_change_user_roles(): void
    {
        $admin = $this->makeUser('admin');
        $author = $this->makeUser('author');

        $this->actingAs($admin)
            ->post(route('admin.users.role', $author), ['role' => 'editor'])
            ->assertRedirect();

        $this->assertSame('editor', $author->fresh()->role);
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.users.role', $admin), ['role' => 'author'])
            ->assertRedirect();

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_non_admin_cannot_change_roles(): void
    {
        $target = $this->makeUser('author');

        $this->actingAs($this->makeUser('editor'))
            ->post(route('admin.users.role', $target), ['role' => 'admin'])
            ->assertForbidden();
        $this->actingAs($this->makeUser('author'))
            ->post(route('admin.users.role', $target), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertSame('author', $target->fresh()->role);
    }

    public function test_role_middleware_blocks_wrong_roles(): void
    {
        Route::middleware(['web', 'auth', 'role:editor,admin'])
            ->get('/__test/editor-only', fn () => 'ok');

        $this->get('/__test/editor-only')->assertRedirect(route('login'));
        $this->actingAs($this->makeUser('author'))->get('/__test/editor-only')->assertForbidden();
        $this->actingAs($this->makeUser('editor'))->get('/__test/editor-only')->assertOk();
        $this->actingAs($this->makeUser('admin'))->get('/__test/editor-only')->assertOk();
    }

    public function test_author_cannot_publish_content(): void
    {
        if (! Route::has('admin.contents.publish') || ! class_exists(Content::class)) {
            $this->markTestSkipped('Publish route (Worker 1) not merged yet — canPublish() helper and role middleware are covered above.');
        }

        $author = $this->makeUser('author');
        $editor = $this->makeUser('editor');
        $contentId = $this->makeContent(['author_id' => $author->id, 'status' => 'draft', 'published_at' => null]);

        $this->actingAs($author)
            ->post(route('admin.contents.publish', $contentId))
            ->assertForbidden();

        $response = $this->actingAs($editor)->post(route('admin.contents.publish', $contentId));
        $this->assertNotEquals(403, $response->status());
    }

    public function test_author_cannot_edit_another_authors_content(): void
    {
        if (! Route::has('admin.contents.edit') || ! class_exists(Content::class)) {
            $this->markTestSkipped('Content edit route (Worker 1) not merged yet — canEditContent() helper is covered above.');
        }

        $author = $this->makeUser('author');
        $otherAuthor = $this->makeUser('author');
        $contentId = $this->makeContent(['author_id' => $otherAuthor->id, 'status' => 'draft', 'published_at' => null]);

        $this->actingAs($author)
            ->get(route('admin.contents.edit', $contentId))
            ->assertForbidden();
    }
}
