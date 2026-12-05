<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tag;
use App\Services\SlugService;
use Illuminate\Database\Seeder;

class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'أخبار', 'description' => 'آخر أخبار الشركة والمجال.'],
            ['name' => 'مقالات', 'description' => 'مقالات عامة في التقنية والأعمال.'],
            ['name' => 'تقنية', 'description' => 'مواضيع تقنية وبرمجية.'],
            ['name' => 'تصميم', 'description' => 'مواضيع التصميم والهوية البصرية.'],
        ];

        foreach ($categories as $i => $category) {
            Category::updateOrCreate(
                ['slug' => SlugService::slugify($category['name'])],
                $category + ['sort_order' => $i + 1]
            );
        }

        $tags = ['براعة', 'لارافيل', 'تصميم عربي', 'تجارة إلكترونية', 'تحسين محركات البحث'];

        foreach ($tags as $tag) {
            Tag::updateOrCreate(
                ['slug' => SlugService::slugify($tag)],
                ['name' => $tag]
            );
        }
    }
}
