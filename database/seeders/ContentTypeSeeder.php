<?php

namespace Database\Seeders;

use App\Models\ContentType;
use Illuminate\Database\Seeder;

class ContentTypeSeeder extends Seeder
{
    public function run(): void
    {
        ContentType::updateOrCreate(
            ['slug' => 'page'],
            [
                'name' => 'صفحة',
                'description' => 'صفحات الموقع الثابتة مثل الرئيسية ومن نحن وتواصل معنا.',
                'fields' => [],
                'is_builtin' => true,
                'icon' => '📄',
            ]
        );

        ContentType::updateOrCreate(
            ['slug' => 'post'],
            [
                'name' => 'مقال',
                'description' => 'مقالات المدونة والأخبار.',
                'fields' => [],
                'is_builtin' => true,
                'icon' => '✍️',
            ]
        );

        ContentType::updateOrCreate(
            ['slug' => 'service'],
            [
                'name' => 'خدمة',
                'description' => 'خدمات الشركة المعروضة في الموقع.',
                'fields' => [
                    ['key' => 'icon', 'label' => 'الأيقونة', 'type' => 'text', 'required' => false],
                    ['key' => 'price_from', 'label' => 'السعر يبدأ من', 'type' => 'number', 'required' => false],
                    ['key' => 'duration', 'label' => 'مدة التنفيذ', 'type' => 'text', 'required' => false],
                    ['key' => 'featured', 'label' => 'خدمة مميزة', 'type' => 'select', 'required' => false, 'options' => ['نعم', 'لا']],
                ],
                'is_builtin' => false,
                'icon' => '🛠️',
            ]
        );
    }
}
