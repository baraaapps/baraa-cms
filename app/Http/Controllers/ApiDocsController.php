<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ApiDocsController extends Controller
{
    public function __invoke(): View
    {
        $base = url('/api/v1');

        $endpoints = [
            [
                'method' => 'GET', 'path' => '/api/v1/posts',
                'title' => 'قائمة المقالات المنشورة',
                'description' => 'يعيد المقالات المنشورة فقط. عوامل التصفية: category (slug)، tag (slug)، search، per_page.',
                'curl' => "curl \"{$base}/posts?per_page=5\"",
                'response' => $this->listExample('post'),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/posts/{slug}',
                'title' => 'مقال واحد',
                'description' => 'يعيد مقالاً منشوراً واحداً عبر slug. إن لم يكن منشوراً يعيد 404 إلا بتوكن صالح مع include_drafts=1.',
                'curl' => "curl \"{$base}/posts/كيف-تبني-متجرك-الإلكتروني-الأول\"",
                'response' => $this->singleExample('post'),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/pages',
                'title' => 'قائمة الصفحات المنشورة',
                'description' => 'يعيد الصفحات المنشورة فقط (الرئيسية، عن الشركة، خدماتنا، تواصل معنا…).',
                'curl' => "curl \"{$base}/pages\"",
                'response' => $this->listExample('page'),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/pages/{slug}',
                'title' => 'صفحة واحدة',
                'description' => 'يعيد صفحة منشورة واحدة عبر slug.',
                'curl' => "curl \"{$base}/pages/عن-الشركة\"",
                'response' => $this->singleExample('page'),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/contents?type=service',
                'title' => 'محتوى حسب النوع',
                'description' => 'يعيد محتوى أي نوع: ?type=post أو page أو service. يدعم أيضاً ?category و ?slug و ?search.',
                'curl' => "curl \"{$base}/contents?type=service\"",
                'response' => $this->listExample('service'),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/contents/{slug}',
                'title' => 'محتوى واحد',
                'description' => 'يعيد عنصر محتوى واحداً عبر slug (أي نوع).',
                'curl' => "curl \"{$base}/contents/تصميم-مواقع\"",
                'response' => $this->singleExample('service'),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/media',
                'title' => 'قائمة الوسائط',
                'description' => 'يعيد ملفات الوسائط مع روابطها المباشرة. يدعم ?per_page.',
                'curl' => "curl \"{$base}/media\"",
                'response' => json_encode(['data' => [['id' => 1, 'filename' => 'hero.svg', 'original_name' => 'hero.svg', 'url' => '/media/seed/hero.svg', 'mime' => 'image/svg+xml', 'size' => 1024, 'alt' => 'صورة رئيسية', 'created_at' => '2026-01-02']], 'meta' => ['total' => 6, 'per_page' => 15, 'current_page' => 1]], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/categories',
                'title' => 'قائمة التصنيفات',
                'description' => 'يعيد التصنيفات مع عدد المحتوى المنشور في كل تصنيف.',
                'curl' => "curl \"{$base}/categories\"",
                'response' => json_encode(['data' => [['id' => 1, 'name' => 'أخبار', 'slug' => 'أخبار', 'description' => null, 'contents_count' => 2]], 'meta' => ['total' => 4, 'per_page' => 15, 'current_page' => 1]], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/tags',
                'title' => 'قائمة الوسوم',
                'description' => 'يعيد الوسوم مع عدد المحتوى المنشور في كل وسم.',
                'curl' => "curl \"{$base}/tags\"",
                'response' => json_encode(['data' => [['id' => 1, 'name' => 'براعة', 'slug' => 'براعة', 'contents_count' => 3]], 'meta' => ['total' => 5, 'per_page' => 15, 'current_page' => 1]], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ],
            [
                'method' => 'GET', 'path' => '/api/v1/posts?include_drafts=1',
                'title' => 'المسودات (بتوكن API)',
                'description' => 'مع توكن صالح لمستخدم يستطيع عرض المسودات (مدير/محرر) و ?include_drafts=1 تُعاد المسودات وقيد المراجعة والمجدولة أيضاً. بدون توكن تُعاد المنشورة فقط، والتوكن غير الصالح يُتجاهل.',
                'curl' => "curl -H \"Authorization: Bearer cms_xxx\" \"{$base}/posts?include_drafts=1\"",
                'response' => $this->listExample('post'),
            ],
        ];

        return view('admin.api-docs.index', ['endpoints' => $endpoints]);
    }

    protected function singleExample(string $type): string
    {
        return json_encode(['data' => $this->itemExample($type)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    protected function listExample(string $type): string
    {
        return json_encode([
            'data' => [$this->itemExample($type)],
            'meta' => ['total' => 6, 'per_page' => 15, 'current_page' => 1],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    protected function itemExample(string $type): array
    {
        return [
            'id' => 1,
            'title' => $type === 'page' ? 'عن الشركة' : ($type === 'service' ? 'تصميم مواقع' : 'كيف تبني متجرك الإلكتروني الأول'),
            'slug' => $type === 'page' ? 'عن-الشركة' : ($type === 'service' ? 'تصميم-مواقع' : 'كيف-تبني-متجرك-الإلكتروني-الأول'),
            'type' => $type,
            'status' => 'published',
            'excerpt' => 'نبذة مختصرة عن هذا المحتوى.',
            'blocks' => [['type' => 'heading', 'data' => ['text' => 'عنوان الفقرة', 'level' => 2]], ['type' => 'paragraph', 'data' => ['text' => 'نص الفقرة هنا.']]],
            'data' => $type === 'service' ? ['icon' => 'globe', 'price_from' => 1500, 'duration' => 'أسبوعان', 'featured' => 'نعم'] : [],
            'published_at' => '2026-01-02',
            'author' => ['id' => 1, 'name' => 'مدير الموقع'],
            'categories' => [['id' => 1, 'name' => 'أخبار', 'slug' => 'أخبار']],
            'tags' => [['id' => 1, 'name' => 'براعة', 'slug' => 'براعة']],
        ];
    }
}
