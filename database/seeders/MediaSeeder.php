<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Generates 6 SVG placeholder files in public/media/seed/ (gradient
 * background + big Arabic initial letter) and their Media records.
 *
 * IMPORTANT (DatabaseSeeder order): run this seeder FIRST among the module
 * seeders (after the users are seeded) so these records get ids 1–6 on a
 * fresh database. Worker 5 wires DatabaseSeeder.
 */
class MediaSeeder extends Seeder
{
    /**
     * [filename, letter, gradient from, gradient to, alt text]
     */
    private const PLACEHOLDERS = [
        ['baraa-hero.svg', 'ب', '#0F2A43', '#14B8A6', 'صورة توضيحية — شعار براعة'],
        ['article.svg', 'م', '#1E3A5F', '#0EA5E9', 'صورة توضيحية — مقال'],
        ['tech.svg', 'ت', '#0F2A43', '#6366F1', 'صورة توضيحية — تقنية'],
        ['services.svg', 'خ', '#134E4A', '#14B8A6', 'صورة توضيحية — خدمات'],
        ['store.svg', 'س', '#7C2D12', '#F59E0B', 'صورة توضيحية — متجر إلكتروني'],
        ['design.svg', 'د', '#4C1D95', '#EC4899', 'صورة توضيحية — تصميم'],
    ];

    public function run(): void
    {
        $user = User::first() ?? User::factory()->create([
            'name' => 'مدير براعة',
            'email' => 'admin@baraaapps.com',
            'password' => 'admin123',
        ]);

        $directory = public_path('media/seed');
        File::ensureDirectoryExists($directory);

        foreach (self::PLACEHOLDERS as [$filename, $letter, $from, $to, $alt]) {
            $svg = $this->svg($letter, $from, $to);
            $path = $directory . '/' . $filename;
            File::put($path, $svg);

            Media::create([
                'user_id' => $user->id,
                'filename' => $filename,
                'original_name' => $filename,
                'path' => 'media/seed/' . $filename,
                'mime' => 'image/svg+xml',
                'size' => File::size($path),
                'width' => 800,
                'height' => 600,
                'alt' => $alt,
                'folder' => 'seed',
            ]);
        }
    }

    private function svg(string $letter, string $from, string $to): string
    {
        $letterEsc = htmlspecialchars($letter, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img">
              <defs>
                <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="{$from}"/>
                  <stop offset="1" stop-color="{$to}"/>
                </linearGradient>
              </defs>
              <rect width="800" height="600" fill="url(#g)"/>
              <circle cx="400" cy="300" r="190" fill="#ffffff" fill-opacity="0.12"/>
              <text x="400" y="400" font-family="sans-serif" font-size="280" font-weight="bold" fill="#ffffff" text-anchor="middle">{$letterEsc}</text>
            </svg>
            SVG;
    }
}
