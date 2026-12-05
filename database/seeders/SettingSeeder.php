<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the default site settings.
     */
    public function run(): void
    {
        $defaults = [
            'site.name' => 'شركة براعة',
            'site.description' => 'شركة براعة — حلول رقمية عربية: تصميم مواقع، متاجر إلكترونية، وتحسين محركات البحث.',
            'site.language' => 'ar',
            'site.posts_per_page' => '9',
            'reading.homepage_type' => 'page',
            'reading.homepage_id' => null,
        ];

        foreach ($defaults as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
