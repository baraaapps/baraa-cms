<?php

namespace Tests\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/**
 * Test doubles for the models owned by Workers 1, 3 and 4.
 *
 * They are aliased to App\Models\{Content,ContentType,Category,Tag,Comment,Media}
 * ONLY when the real classes do not exist yet, so the Worker 2 tests run
 * standalone today and automatically use the real models once the other
 * workers land. Tables are created (per the spec's required fields) only
 * when the real migrations have not already created them.
 */
class CmsTestSupport
{
    public static function aliasStubModels(): void
    {
        $map = [
            \App\Models\ContentType::class => StubContentType::class,
            \App\Models\Content::class => StubContent::class,
            \App\Models\Category::class => StubCategory::class,
            \App\Models\Tag::class => StubTag::class,
            \App\Models\Comment::class => StubComment::class,
            \App\Models\Media::class => StubMedia::class,
        ];

        foreach ($map as $real => $stub) {
            if (! class_exists($real, false) && ! class_exists($real)) {
                class_alias($stub, $real);
            }
        }
    }

    public static function createStubTables(): void
    {
        if (! Schema::hasTable('content_types')) {
            Schema::create('content_types', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->json('fields')->nullable();
                $table->boolean('is_builtin')->default(false);
                $table->string('icon')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('contents')) {
            Schema::create('contents', function ($table) {
                $table->id();
                $table->foreignId('content_type_id')->constrained('content_types');
                $table->foreignId('author_id')->constrained('users');
                $table->string('title');
                $table->string('slug');
                $table->text('excerpt')->nullable();
                $table->json('blocks')->nullable();
                $table->json('data')->nullable();
                $table->string('status')->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->timestamp('scheduled_at')->nullable();
                $table->foreignId('parent_id')->nullable();
                $table->string('meta_title')->nullable();
                $table->text('meta_description')->nullable();
                $table->string('og_image')->nullable();
                $table->foreignId('featured_image_id')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['content_type_id', 'slug']);
            });
        }

        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->foreignId('parent_id')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tags')) {
            Schema::create('tags', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('category_content')) {
            Schema::create('category_content', function ($table) {
                $table->id();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('content_tag')) {
            Schema::create('content_tag', function ($table) {
                $table->id();
                $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
                $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('comments')) {
            Schema::create('comments', function ($table) {
                $table->id();
                $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
                $table->string('author_name');
                $table->string('author_email');
                $table->text('body');
                $table->string('status')->default('pending');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('media')) {
            Schema::create('media', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users');
                $table->string('filename');
                $table->string('original_name');
                $table->string('path');
                $table->string('mime');
                $table->integer('size')->default(0);
                $table->integer('width')->nullable();
                $table->integer('height')->nullable();
                $table->string('alt')->nullable();
                $table->string('folder')->nullable();
                $table->timestamps();
            });
        }
    }
}

class StubContentType extends Model
{
    protected $table = 'content_types';
    protected $guarded = [];
    protected $casts = ['fields' => 'array', 'is_builtin' => 'boolean'];

    public function contents(): HasMany
    {
        return $this->hasMany(StubContent::class, 'content_type_id');
    }
}

class StubContent extends Model
{
    protected $table = 'contents';
    protected $guarded = [];
    protected $casts = [
        'blocks' => 'array',
        'data' => 'array',
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(StubContentType::class, 'content_type_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'author_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(StubCategory::class, 'category_content', 'content_id', 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(StubTag::class, 'content_tag', 'content_id', 'tag_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(StubComment::class, 'content_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('status', 'published')
                ->orWhere(function ($q2) {
                    $q2->where('status', 'scheduled')->where('published_at', '<=', now());
                });
        });
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            || ($this->status === 'scheduled' && $this->published_at && $this->published_at->lte(now()));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'مسودة',
            'review' => 'قيد المراجعة',
            'published' => 'منشور',
            'scheduled' => 'مجدول',
            default => $this->status,
        };
    }

    public function url(): string
    {
        $type = $this->type?->slug ?? 'post';

        return match ($type) {
            'page' => '/'.$this->slug,
            'post' => '/blog/'.$this->slug,
            default => '/'.$type.'/'.$this->slug,
        };
    }
}

class StubCategory extends Model
{
    protected $table = 'categories';
    protected $guarded = [];

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(StubContent::class, 'category_content', 'category_id', 'content_id');
    }
}

class StubTag extends Model
{
    protected $table = 'tags';
    protected $guarded = [];

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(StubContent::class, 'content_tag', 'tag_id', 'content_id');
    }
}

class StubComment extends Model
{
    protected $table = 'comments';
    protected $guarded = [];

    public function content(): BelongsTo
    {
        return $this->belongsTo(StubContent::class, 'content_id');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }
}

class StubMedia extends Model
{
    protected $table = 'media';
    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function url(): string
    {
        return '/'.ltrim($this->path, '/');
    }
}
