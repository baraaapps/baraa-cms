<?php

namespace App\Services;

use App\Models\Content;

class SlugService
{
    /**
     * Build an Arabic-preserving slug for a title, unique within the given
     * content type (type slug, e.g. "post"). Str::slug() destroys Arabic,
     * so this keeps Arabic letters, digits, Latin letters and "-".
     */
    public function make(string $title, string $type = 'post', ?int $excludeId = null): string
    {
        $base = self::slugify($title);

        if ($base === '') {
            $base = 'content';
        }

        return self::unique($base, $type, $excludeId);
    }

    /**
     * Arabic-preserving slugify: trim, collapse whitespace to "-", keep
     * only Arabic letters/digits/Latin letters/"-", lowercase Latin,
     * dedupe "-" and trim it from the ends.
     */
    public static function slugify(string $title): string
    {
        $slug = trim($title);
        $slug = preg_replace('/\s+/u', '-', $slug) ?? '';
        // Keep letters and numbers only (Arabic letters included via \p{L}).
        // \p{Arabic} would also keep Arabic punctuation/marks (؟ ، tanwin…).
        $slug = preg_replace('/[^\p{L}\p{N}-]+/u', '', $slug) ?? '';
        $slug = mb_strtolower($slug, 'UTF-8');
        $slug = preg_replace('/-+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug;
    }

    /**
     * Make a slug unique within a content type, appending -2, -3, …
     * (excluding $excludeId, e.g. the record being updated).
     */
    public static function unique(string $slug, string $type, ?int $excludeId = null): string
    {
        $candidate = $slug;
        $suffix = 2;

        while (self::exists($candidate, $type, $excludeId)) {
            $candidate = $slug.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    protected static function exists(string $slug, string $type, ?int $excludeId): bool
    {
        $query = Content::query()
            ->where('slug', $slug)
            ->whereHas('type', fn ($q) => $q->where('slug', $type));

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
