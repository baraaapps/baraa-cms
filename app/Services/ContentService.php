<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentRevision;
use App\Models\ContentType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

class ContentService
{
    public function __construct(
        protected SlugService $slugs,
    ) {}

    /**
     * Create a new content record. Slug is generated Arabic-preserving and
     * unique within its type; an empty slug base falls back to content-{id}.
     */
    public function create(array $data, User $author): Content
    {
        $type = $this->resolveType($data);

        $slug = $this->slugs->make($data['title'], $type->slug);

        $content = new Content([
            'content_type_id' => $type->id,
            'author_id' => $author->id,
            'title' => $data['title'],
            'slug' => $slug,
            'excerpt' => $data['excerpt'] ?? null,
            'blocks' => $this->normalizeBlocks($data['blocks'] ?? null),
            'data' => $this->normalizeData($data['data'] ?? $data['custom_fields'] ?? null),
            'status' => $data['status'] ?? Content::STATUS_DRAFT,
            'parent_id' => $data['parent_id'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'featured_image_id' => $data['featured_image_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        if ($content->status === Content::STATUS_PUBLISHED && empty($data['published_at'])) {
            $content->published_at = now();
        } elseif (! empty($data['published_at'])) {
            $content->published_at = $data['published_at'];
        }

        if (! empty($data['scheduled_at'])) {
            $content->scheduled_at = $data['scheduled_at'];
        }

        $content->save();

        // Fallback for titles that produce no slug characters at all.
        if ($slug === 'content') {
            $content->slug = 'content-'.$content->id;
            $content->save();
        }

        $this->syncTaxonomies($content, $data);

        return $content->fresh();
    }

    /**
     * Update a content record. A revision snapshot of the current state is
     * written BEFORE applying changes when title, blocks or status change.
     */
    public function update(Content $c, array $data): Content
    {
        $changed = collect(['title', 'blocks', 'status'])
            ->contains(fn (string $key) => array_key_exists($key, $data)
                && $data[$key] !== $c->getAttribute($key));

        if ($changed) {
            $this->snapshot($c, $data['revision_note'] ?? null);
        }

        if (array_key_exists('title', $data)) {
            $c->title = $data['title'];
            // Regenerate the slug when the title changed and no slug was given.
            if (! array_key_exists('slug', $data)) {
                $c->slug = $this->slugs->make($data['title'], $c->type->slug, $c->id);
            }
        }

        if (array_key_exists('slug', $data) && $data['slug'] !== '') {
            $c->slug = SlugService::unique(
                SlugService::slugify($data['slug']),
                $c->type->slug,
                $c->id
            );
        }

        foreach (['excerpt', 'parent_id', 'meta_title', 'meta_description', 'featured_image_id', 'sort_order'] as $field) {
            if (array_key_exists($field, $data)) {
                $c->{$field} = $data[$field];
            }
        }

        if (array_key_exists('blocks', $data)) {
            $c->blocks = $this->normalizeBlocks($data['blocks']);
        }

        if (array_key_exists('data', $data) || array_key_exists('custom_fields', $data)) {
            $c->data = $this->normalizeData($data['data'] ?? $data['custom_fields'] ?? null);
        }

        if (array_key_exists('status', $data)) {
            $c->status = $data['status'];

            if ($c->status === Content::STATUS_PUBLISHED && $c->published_at === null) {
                $c->published_at = now();
            }
        }

        if (array_key_exists('published_at', $data)) {
            $c->published_at = $data['published_at'];
        }

        if (array_key_exists('scheduled_at', $data)) {
            $c->scheduled_at = $data['scheduled_at'];
        }

        $c->save();

        $this->syncTaxonomies($c, $data);

        return $c->fresh();
    }

    /**
     * Submit a draft for review. Authors may submit only their own drafts;
     * admins/editors may submit any content.
     */
    public function submitForReview(Content $c, User $u): void
    {
        $allowed = ($u->isAdmin() || $u->isEditor())
            || ($u->isAuthor() && $c->author_id === $u->id && $c->status === Content::STATUS_DRAFT);

        if (! $allowed) {
            throw new AuthorizationException('لا يمكنك إرسال هذا المحتوى للمراجعة.');
        }

        $c->status = Content::STATUS_REVIEW;
        $c->save();
    }

    /**
     * Publish content. Editors and admins only.
     */
    public function publish(Content $c, User $u): void
    {
        if (! $u->canPublish()) {
            throw new AuthorizationException('ليس لديك صلاحية نشر المحتوى.');
        }

        $c->status = Content::STATUS_PUBLISHED;
        $c->published_at = now();
        $c->scheduled_at = null;
        $c->save();
    }

    /**
     * Schedule content for future publishing. Editors and admins only.
     */
    public function schedule(Content $c, User $u, Carbon $at): void
    {
        if (! $u->canPublish()) {
            throw new AuthorizationException('ليس لديك صلاحية جدولة المحتوى.');
        }

        $c->status = Content::STATUS_SCHEDULED;
        $c->published_at = $at;
        $c->scheduled_at = $at;
        $c->save();
    }

    /**
     * All revisions of a content record, newest first.
     */
    public function revisions(Content $c): Collection
    {
        return $c->revisions()->with('user')->get();
    }

    /**
     * Restore a revision's title/blocks/data/status onto the content.
     * A snapshot of the current state is kept first.
     */
    public function restoreRevision(Content $c, ContentRevision $rev, User $u): void
    {
        if (! $u->canEditContent($c)) {
            throw new AuthorizationException('ليس لديك صلاحية استعادة هذه المراجعة.');
        }

        if ($rev->content_id !== $c->id) {
            throw new AuthorizationException('المراجعة لا تنتمي إلى هذا المحتوى.');
        }

        $this->snapshot($c, 'قبل الاستعادة من مراجعة #'.$rev->id);

        $c->title = $rev->title;
        $c->blocks = $rev->blocks;
        $c->data = $rev->data;
        $c->status = $rev->status;
        $c->save();
    }

    /**
     * Write a revision snapshot of the content's CURRENT state.
     */
    public function snapshot(Content $c, ?string $note = null, ?User $user = null): ContentRevision
    {
        return ContentRevision::create([
            'content_id' => $c->id,
            'user_id' => $user?->id ?? $c->author_id,
            'title' => $c->title,
            'blocks' => $c->blocks,
            'data' => $c->data,
            'status' => $c->status,
            'note' => $note,
        ]);
    }

    protected function resolveType(array $data): ContentType
    {
        if (! empty($data['content_type_id'])) {
            return ContentType::findOrFail($data['content_type_id']);
        }

        $typeSlug = $data['type'] ?? $data['content_type'] ?? 'post';

        return ContentType::where('slug', $typeSlug)->firstOrFail();
    }

    protected function normalizeBlocks(mixed $blocks): array
    {
        if ($blocks === null) {
            return [];
        }

        if (is_string($blocks)) {
            $decoded = json_decode($blocks, true);

            return is_array($decoded) ? array_values($decoded) : [];
        }

        return is_array($blocks) ? array_values($blocks) : [];
    }

    protected function normalizeData(mixed $data): ?array
    {
        if ($data === null) {
            return null;
        }

        if (is_string($data)) {
            $decoded = json_decode($data, true);

            return is_array($decoded) ? $decoded : null;
        }

        return is_array($data) ? $data : null;
    }

    protected function syncTaxonomies(Content $c, array $data): void
    {
        if (array_key_exists('categories', $data) && is_array($data['categories'])) {
            $c->categories()->sync($data['categories']);
        }

        if (array_key_exists('tags', $data) && is_array($data['tags'])) {
            $c->tags()->sync($data['tags']);
        }
    }
}
