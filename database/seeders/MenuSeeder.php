<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Seed the main site menu.
     */
    public function run(): void
    {
        Menu::updateOrCreate(
            ['name' => 'القائمة الرئيسية'],
            ['items' => [
                ['label' => 'الرئيسية', 'url' => '/', 'sort' => 1],
                ['label' => 'عن الشركة', 'url' => '/عن-الشركة', 'sort' => 2],
                ['label' => 'خدماتنا', 'url' => '/خدماتنا', 'sort' => 3],
                ['label' => 'المدونة', 'url' => '/blog', 'sort' => 4],
                ['label' => 'تواصل معنا', 'url' => '/تواصل-معنا', 'sort' => 5],
            ]]
        );
    }
}
