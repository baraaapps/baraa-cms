<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaService
{
    /** Allowed extensions (mime check is done via the `mimes` rule). */
    public const ALLOWED_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];

    /** Max file size in kilobytes (5 MB). */
    public const MAX_SIZE_KB = 5120;

    /**
     * Store an uploaded file under public/media/{Y}/{m}/ and create its record.
     *
     * @throws \Illuminate\Validation\ValidationException on bad mime / oversize file
     */
    public function store(UploadedFile $file, ?string $folder, User $u): Media
    {
        Validator::make(
            ['file' => $file],
            ['file' => 'required|file|mimes:' . implode(',', self::ALLOWED_MIMES) . '|max:' . self::MAX_SIZE_KB],
            [
                'file.mimes' => 'نوع الملف غير مسموح به. الأنواع المسموحة: jpg, jpeg, png, webp, svg, gif.',
                'file.max' => 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).',
            ]
        )->validate();

        $now = now();
        $directory = public_path('media/' . $now->format('Y') . '/' . $now->format('m'));
        File::ensureDirectoryExists($directory);

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $base = $base !== '' ? $base : 'file';
        $filename = $base . '-' . $now->format('YmdHis') . '-' . Str::random(6) . '.' . $extension;

        // Capture mime + size BEFORE move(): the temp file is gone afterwards.
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $size = $file->getSize();
        $originalName = $file->getClientOriginalName();

        $file->move($directory, $filename);

        $relativePath = 'media/' . $now->format('Y') . '/' . $now->format('m') . '/' . $filename;

        $width = null;
        $height = null;
        if ($extension !== 'svg') {
            $dimensions = @getimagesize($directory . '/' . $filename);
            if ($dimensions !== false) {
                [$width, $height] = $dimensions;
            }
        }

        return Media::create([
            'user_id' => $u->id,
            'filename' => $filename,
            'original_name' => $originalName,
            'path' => $relativePath,
            'mime' => $mime,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'alt' => null,
            'folder' => $folder ? trim($folder) : null,
        ]);
    }

    /**
     * Delete a media record and its file.
     *
     * Refuses when the media is referenced by a published content block
     * (image block `data.media_id` or gallery block `data.media_ids[]`).
     *
     * @throws InvalidArgumentException when the media is in use by published content
     */
    public function delete(Media $m): void
    {
        if ($this->isReferencedByPublishedContent($m)) {
            throw new InvalidArgumentException('لا يمكن حذف هذه الوسائط لأنها مستخدمة في محتوى منشور.');
        }

        $fullPath = public_path($m->path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        $m->delete();
    }

    /**
     * Public URL of a media record.
     */
    public function url(Media $m): string
    {
        return $m->url;
    }

    /**
     * Check whether any published content block references this media id.
     * Reads the contents table directly (no dependency on Worker 1's model)
     * and is a no-op until that table exists.
     */
    public function isReferencedByPublishedContent(Media $m): bool
    {
        if (! Schema::hasTable('contents')) {
            return false;
        }

        $blocksList = DB::table('contents')
            ->where('status', 'published')
            ->pluck('blocks');

        foreach ($blocksList as $blocksJson) {
            $blocks = is_string($blocksJson) ? json_decode($blocksJson, true) : $blocksJson;
            if (! is_array($blocks)) {
                continue;
            }

            foreach ($blocks as $block) {
                if (! is_array($block) || ! isset($block['type'], $block['data']) || ! is_array($block['data'])) {
                    continue;
                }

                if ($block['type'] === 'image' && (int) ($block['data']['media_id'] ?? 0) === (int) $m->id) {
                    return true;
                }

                if ($block['type'] === 'gallery' && is_array($block['data']['media_ids'] ?? null)) {
                    foreach ($block['data']['media_ids'] as $id) {
                        if ((int) $id === (int) $m->id) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }
}
