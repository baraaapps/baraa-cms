<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'filename',
        'original_name',
        'path',
        'mime',
        'size',
        'width',
        'height',
        'alt',
        'folder',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Public URL of the file (path is stored relative to public/).
     */
    public function getUrlAttribute(): string
    {
        return asset($this->path);
    }

    public function url(): string
    {
        return $this->url;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
