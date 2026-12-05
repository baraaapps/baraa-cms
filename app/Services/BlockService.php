<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Visual block editor service.
 *
 * Blocks are stored as JSON in `contents.blocks`, each block shaped as:
 *   {"type": "...", "data": {...}}
 *
 * Rendering always escapes user-supplied text (e()).
 * Media existence is checked against the `media` table directly (no
 * dependency on the Media model, which belongs to another module).
 */
class BlockService
{
    /**
     * The 8 block types with Arabic labels and their required data keys.
     */
    public function types(): array
    {
        return [
            'paragraph' => ['label' => 'فقرة', 'fields' => ['text']],
            'heading' => ['label' => 'عنوان', 'fields' => ['text', 'level']],
            'image' => ['label' => 'صورة', 'fields' => ['media_id']],
            'quote' => ['label' => 'اقتباس', 'fields' => ['text', 'cite']],
            'list' => ['label' => 'قائمة', 'fields' => ['items', 'ordered']],
            'gallery' => ['label' => 'معرض صور', 'fields' => ['media_ids']],
            'button' => ['label' => 'زر', 'fields' => ['text', 'url']],
            'divider' => ['label' => 'فاصل', 'fields' => []],
        ];
    }

    /**
     * One empty paragraph block (editor starting state).
     */
    public function empty(): array
    {
        return [
            ['type' => 'paragraph', 'data' => ['text' => '']],
        ];
    }

    /**
     * Validate a blocks array. Rejects unknown types, missing required
     * data, and references to non-existent media.
     */
    public function validate(array $blocks): bool
    {
        $types = $this->types();

        foreach ($blocks as $block) {
            if (! is_array($block) || ! isset($block['type'], $block['data'])) {
                return false;
            }

            $type = $block['type'];
            $data = $block['data'];

            if (! isset($types[$type]) || ! is_array($data)) {
                return false;
            }

            if (! $this->validateBlock($type, $data)) {
                return false;
            }
        }

        return true;
    }

    protected function validateBlock(string $type, array $data): bool
    {
        return match ($type) {
            'paragraph' => $this->hasText($data, 'text'),
            'heading' => $this->hasText($data, 'text')
                && isset($data['level']) && in_array((int) $data['level'], [2, 3, 4], true),
            'image' => isset($data['media_id'])
                && $this->isPositiveInt($data['media_id'])
                && $this->mediaExists((int) $data['media_id']),
            'quote' => $this->hasText($data, 'text')
                && (! isset($data['cite']) || is_string($data['cite'])),
            'list' => isset($data['items']) && is_array($data['items']) && count($data['items']) > 0
                && collect($data['items'])->every(fn ($item) => is_string($item) && trim($item) !== '')
                && (! isset($data['ordered']) || is_bool($data['ordered'])),
            'gallery' => isset($data['media_ids']) && is_array($data['media_ids']) && count($data['media_ids']) > 0
                && collect($data['media_ids'])->every(fn ($id) => $this->isPositiveInt($id) && $this->mediaExists((int) $id)),
            'button' => $this->hasText($data, 'text')
                && isset($data['url']) && is_string($data['url']) && trim($data['url']) !== ''
                && ! str_starts_with(strtolower(trim($data['url'])), 'javascript:'),
            'divider' => true,
            default => false,
        };
    }

    /**
     * Render blocks to HTML. All user text is escaped.
     */
    public function render(array $blocks): string
    {
        $html = '';

        foreach ($blocks as $block) {
            if (! is_array($block) || ! isset($block['type'], $block['data']) || ! is_array($block['data'])) {
                continue;
            }

            $html .= match ($block['type']) {
                'paragraph' => $this->renderParagraph($block['data']),
                'heading' => $this->renderHeading($block['data']),
                'image' => $this->renderImage($block['data']),
                'quote' => $this->renderQuote($block['data']),
                'list' => $this->renderList($block['data']),
                'gallery' => $this->renderGallery($block['data']),
                'button' => $this->renderButton($block['data']),
                'divider' => '<hr class="cms-divider">'."\n",
                default => '',
            };
        }

        return $html;
    }

    protected function renderParagraph(array $data): string
    {
        return '<p class="cms-paragraph">'.e($data['text'] ?? '')."</p>\n";
    }

    protected function renderHeading(array $data): string
    {
        $level = isset($data['level']) && in_array((int) $data['level'], [2, 3, 4], true)
            ? (int) $data['level']
            : 2;

        return '<h'.$level.' class="cms-heading">'.e($data['text'] ?? '').'</h'.$level.">\n";
    }

    protected function renderImage(array $data): string
    {
        $media = isset($data['media_id']) ? $this->findMedia((int) $data['media_id']) : null;

        if (! $media) {
            return '<div class="cms-image-placeholder">'.e($data['alt'] ?? 'صورة')."</div>\n";
        }

        $alt = e($media->alt ?? ($data['alt'] ?? ''));
        $src = e('/'.ltrim($media->path, '/'));

        return '<figure class="cms-image"><img src="'.$src.'" alt="'.$alt.'" loading="lazy"></figure>'."\n";
    }

    protected function renderQuote(array $data): string
    {
        $html = '<blockquote class="cms-quote"><p>'.e($data['text'] ?? '').'</p>';

        if (! empty($data['cite'])) {
            $html .= '<cite>— '.e($data['cite']).'</cite>';
        }

        return $html."</blockquote>\n";
    }

    protected function renderList(array $data): string
    {
        $tag = ! empty($data['ordered']) ? 'ol' : 'ul';
        $html = '<'.$tag.' class="cms-list">';

        foreach ((array) ($data['items'] ?? []) as $item) {
            $html .= '<li>'.e((string) $item).'</li>';
        }

        return $html.'</'.$tag.">\n";
    }

    protected function renderGallery(array $data): string
    {
        $html = '<div class="cms-gallery">';

        foreach ((array) ($data['media_ids'] ?? []) as $id) {
            $media = $this->findMedia((int) $id);

            if ($media) {
                $html .= '<figure class="cms-gallery-item"><img src="'.e('/'.ltrim($media->path, '/')).'" alt="'.e($media->alt ?? '').'" loading="lazy"></figure>';
            } else {
                $html .= '<div class="cms-gallery-item cms-image-placeholder">صورة</div>';
            }
        }

        return $html."</div>\n";
    }

    protected function renderButton(array $data): string
    {
        $url = trim((string) ($data['url'] ?? ''));

        if ($url === '' || str_starts_with(strtolower($url), 'javascript:')) {
            $url = '#';
        }

        return '<p class="cms-button-wrap"><a class="cms-button" href="'.e($url).'">'.e($data['text'] ?? '')."</a></p>\n";
    }

    protected function hasText(array $data, string $key): bool
    {
        return isset($data[$key]) && is_string($data[$key]) && trim($data[$key]) !== '';
    }

    protected function isPositiveInt(mixed $value): bool
    {
        return (is_int($value) || (is_string($value) && ctype_digit($value)))
            && (int) $value > 0;
    }

    /**
     * True when the media row exists. When the media table does not exist
     * yet (media module not migrated), a positive id is accepted so the
     * editor stays usable.
     */
    protected function mediaExists(int $id): bool
    {
        if (! Schema::hasTable('media')) {
            return true;
        }

        return DB::table('media')->where('id', $id)->exists();
    }

    protected function findMedia(int $id): ?object
    {
        if (! Schema::hasTable('media')) {
            return null;
        }

        return DB::table('media')->where('id', $id)->first();
    }
}
