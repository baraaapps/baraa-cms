<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'fields',
        'is_builtin',
        'icon',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'is_builtin' => 'boolean',
        ];
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    /**
     * Custom field definitions, always an array.
     *
     * @return array<int, array{key: string, label: string, type: string, required: bool, options?: array}>
     */
    public function fieldDefinitions(): array
    {
        return $this->fields ?? [];
    }

    public function fieldDefinition(string $key): ?array
    {
        foreach ($this->fieldDefinitions() as $field) {
            if (($field['key'] ?? null) === $key) {
                return $field;
            }
        }

        return null;
    }
}
