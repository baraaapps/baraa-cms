<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token_hash',
        'abilities',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
        ];
    }

    protected $hidden = ['token_hash'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Create a token for a user. Returns [ApiToken $token, string $plainToken].
     * The plain token is shown ONCE — only its sha256 hash is stored.
     */
    public static function createToken(User $user, string $name, array $abilities = []): array
    {
        $plain = 'cms_' . Str::random(40);

        $token = static::create([
            'user_id' => $user->id,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'abilities' => $abilities,
        ]);

        return [$token, $plain];
    }

    public function hasAbility(string $ability): bool
    {
        $abilities = $this->abilities ?? [];

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }

    /** Whether this token's owner may view drafts via the API. */
    public function canViewDrafts(): bool
    {
        if ($this->hasAbility('content.view_drafts')) {
            return true;
        }

        $user = $this->user;

        if ($user && isset($user->role)) {
            return in_array($user->role, ['admin', 'editor'], true);
        }

        if ($user && method_exists($user, 'canPublish') && $user->canPublish()) {
            return true;
        }

        return false;
    }
}
