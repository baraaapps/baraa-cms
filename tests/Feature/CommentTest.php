<?php

namespace Tests\Feature;

use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CommentTest extends TestCase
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

    public function test_public_comment_is_created_as_pending(): void
    {
        $contentId = $this->makeContent();

        $response = $this->post(route('comments.store'), [
            'content_id' => $contentId,
            'author_name' => 'زائر جديد',
            'author_email' => 'visitor@example.com',
            'body' => 'تعليق تجريبي على المقال.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('comments', [
            'content_id' => $contentId,
            'author_name' => 'زائر جديد',
            'status' => 'pending',
        ]);
    }

    public function test_public_comment_requires_valid_data(): void
    {
        $contentId = $this->makeContent();

        // Missing body.
        $this->post(route('comments.store'), [
            'content_id' => $contentId,
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
        ])->assertSessionHasErrors('body');

        // Invalid email.
        $this->post(route('comments.store'), [
            'content_id' => $contentId,
            'author_name' => 'زائر',
            'author_email' => 'not-an-email',
            'body' => 'نص التعليق.',
        ])->assertSessionHasErrors('author_email');

        // Non-existent content.
        $this->post(route('comments.store'), [
            'content_id' => 999999,
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
            'body' => 'نص التعليق.',
        ])->assertSessionHasErrors('content_id');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_only_approved_comments_are_visible(): void
    {
        $contentId = $this->makeContent();

        $approved = Comment::create([
            'content_id' => $contentId,
            'author_name' => 'معتمد',
            'author_email' => 'approved@example.com',
            'body' => 'تعليق معتمد يظهر للجميع.',
            'status' => 'approved',
        ]);
        $pending = Comment::create([
            'content_id' => $contentId,
            'author_name' => 'منتظر',
            'author_email' => 'pending@example.com',
            'body' => 'تعليق قيد المراجعة لا يظهر بعد.',
            'status' => 'pending',
        ]);

        // The approved() scope is what the public post page uses.
        $visible = Comment::approved()->where('content_id', $contentId)->get();
        $this->assertTrue($visible->contains($approved));
        $this->assertFalse($visible->contains($pending));

        // And on the real public post page, once Worker 2's route exists.
        if (! Route::has('theme.post')) {
            $this->markTestSkipped('Public post page (theme.post, Worker 2) not merged yet — scope check above covers visibility.');
        }

        $slug = \Illuminate\Support\Facades\DB::table('contents')->where('id', $contentId)->value('slug');
        $response = $this->get(route('theme.post', ['slug' => $slug]));
        $response->assertOk();
        $response->assertSee('تعليق معتمد يظهر للجميع.');
        $response->assertDontSee('تعليق قيد المراجعة لا يظهر بعد.');
    }

    public function test_editor_can_approve_and_reject_comments(): void
    {
        $editor = $this->makeUser('editor');
        $contentId = $this->makeContent();
        $comment = Comment::create([
            'content_id' => $contentId,
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
            'body' => 'تعليق بانتظار الاعتماد.',
            'status' => 'pending',
        ]);

        $this->actingAs($editor)
            ->post(route('admin.comments.approve', $comment))
            ->assertRedirect();
        $this->assertSame('approved', $comment->fresh()->status);

        $this->actingAs($editor)
            ->post(route('admin.comments.reject', $comment))
            ->assertRedirect();
        $this->assertSame('rejected', $comment->fresh()->status);
    }

    public function test_author_cannot_moderate_comments(): void
    {
        $author = $this->makeUser('author');
        $comment = Comment::create([
            'content_id' => $this->makeContent(),
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
            'body' => 'تعليق.',
            'status' => 'pending',
        ]);

        $this->actingAs($author)->post(route('admin.comments.approve', $comment))->assertForbidden();
        $this->actingAs($author)->post(route('admin.comments.reject', $comment))->assertForbidden();
        $this->assertSame('pending', $comment->fresh()->status);
    }

    public function test_guest_cannot_access_comments_admin(): void
    {
        $this->get(route('admin.comments.index'))->assertRedirect(route('login'));
    }

    public function test_editor_can_view_comments_moderation_queue(): void
    {
        $editor = $this->makeUser('editor');
        Comment::create([
            'content_id' => $this->makeContent(),
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
            'body' => 'تعليق في قائمة المراجعة.',
            'status' => 'pending',
        ]);

        $this->actingAs($editor)
            ->get(route('admin.comments.index'))
            ->assertOk()
            ->assertSee('تعليق في قائمة المراجعة.')
            ->assertSee('اعتماد');
    }

    public function test_comment_submission_is_rate_limited(): void
    {
        $contentId = $this->makeContent();
        $payload = [
            'content_id' => $contentId,
            'author_name' => 'زائر',
            'author_email' => 'visitor@example.com',
            'body' => 'تعليق تجريبي.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('comments.store'), $payload)->assertRedirect();
        }

        // The 6th submission within a minute is throttled.
        $this->post(route('comments.store'), $payload)->assertStatus(429);
    }
}
