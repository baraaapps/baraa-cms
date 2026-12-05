<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Content extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_REVIEW = 'review';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_REVIEW,
        self::STATUS_PUBLISHED,
        self::STATUS_SCHEDULED,
    ];

    protected $fillable = [
        'content_type_id',
        'author_id',
        'title',
        'slug',
        'excerpt',
        'blocks',
        'data',
        'status',
        'published_at',
        'scheduled_at',
        'parent_id',
        'meta_title',
        'meta_description',
        'featured_image_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'data' => 'array',
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ContentType::class, 'content_type_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Content::class, 'parent_id')->orderBy('sort_order');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_content');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'content_tag');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ContentRevision::class)->latest();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_image_id');
    }

    /**
     * Published content, plus scheduled content whose publish time has
     * arrived (belt and braces with the cms:publish-scheduled command).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', self::STATUS_PUBLISHED)
                ->orWhere(function (Builder $q2) {
                    $q2->where('status', self::STATUS_SCHEDULED)
                        ->where('published_at', '<=', now());
                });
        });
    }

    public function scopeOfType(Builder $query, string $typeSlug): Builder
    {
        return $query->whereHas('type', fn (Builder $q) => $q->where('slug', $typeSlug));
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function isPublished(): bool
    {
        if ($this->status === self::STATUS_PUBLISHED) {
            return true;
        }

        return $this->status === self::STATUS_SCHEDULED
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'منشور',
            self::STATUS_REVIEW => 'قيد المراجعة',
            self::STATUS_SCHEDULED => 'مجدول',
            default => 'مسودة',
        };
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'مسودة',
            self::STATUS_REVIEW => 'قيد المراجعة',
            self::STATUS_PUBLISHED => 'منشور',
            self::STATUS_SCHEDULED => 'مجدول',
        ];
    }

    /**
     * Public URL by content type: page → /{slug}, post → /blog/{slug},
     * any other type → /{type}/{slug}.
     */
    public function url(): string
    {
        $typeSlug = $this->type?->slug ?? 'post';

        return match ($typeSlug) {
            'page' => '/'.$this->slug,
            'post' => '/blog/'.$this->slug,
            default => '/'.$typeSlug.'/'.$this->slug,
        };
    }

    /**
     * Blocks, always an array.
     */
    public function blocksArray(): array
    {
        return $this->blocks ?? [];
    }

    /**
     * Custom field values, always an array.
     */
    public function customData(): array
    {
        return $this->data ?? [];
    }

    public function customValue(string $key, mixed $default = null): mixed
    {
        return $this->customData()[$key] ?? $default;
    }
}
