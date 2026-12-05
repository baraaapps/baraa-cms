<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Content;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    /**
     * Seed 4 demo comments: 2 approved on published posts, 2 pending.
     * Looks posts up by slug and skips silently when the content seed data
     * is not present (e.g. running this seeder before Worker 1's seeders).
     */
    public function run(): void
    {
        $comments = [
            [
                'slug' => 'كيف-تبني-متجرك-الإلكتروني-الأول',
                'author_name' => 'أحمد محمد',
                'author_email' => 'ahmed@example.com',
                'body' => 'مقال رائع ومفيد جدًا، استفدت منه كثيرًا في بداية مشروعي. شكرًا لكم!',
                'status' => 'approved',
            ],
            [
                'slug' => 'أساسيات-تحسين-محركات-البحث-بالعربية',
                'author_name' => 'سارة العتيبي',
                'author_email' => 'sara@example.com',
                'body' => 'شرح واضح ومبسّط، هل يمكنكم كتابة جزء ثانٍ عن تحسين سرعة الموقع؟',
                'status' => 'approved',
            ],
            [
                'slug' => 'دليل-المبتدئين-إلى-لارافيل',
                'author_name' => 'خالد الشمري',
                'author_email' => 'khaled@example.com',
                'body' => 'أنا مبتدئ في لارافيل وهذا المقال ساعدني كثيرًا، بانتظار المزيد.',
                'status' => 'pending',
            ],
            [
                'slug' => 'لماذا-التصميم-العربي-يحتاج-هوية-خاصة',
                'author_name' => 'نورة القحطاني',
                'author_email' => 'noura@example.com',
                'body' => 'موضوع مهم جدًا، الهوية العربية في التصميم تستحق المزيد من الاهتمام.',
                'status' => 'pending',
            ],
        ];

        foreach ($comments as $data) {
            $content = Content::where('slug', $data['slug'])->first();

            if ($content === null) {
                continue;
            }

            Comment::updateOrCreate(
                [
                    'content_id' => $content->id,
                    'author_email' => $data['author_email'],
                ],
                [
                    'author_name' => $data['author_name'],
                    'body' => $data['body'],
                    'status' => $data['status'],
                ],
            );
        }
    }
}
