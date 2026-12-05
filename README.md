# براعة CMS — نظام إدارة محتوى عربي بلا واجهة (Headless)

**Baraa CMS** — Arabic-first headless CMS built with Laravel 13. Visual block editor, publishing workflow (draft → review → published / scheduled), Arabic slugs, media library, comments moderation, roles (admin / editor / author), menus, settings, and a public JSON API (`/api/v1`) with token access to drafts. No external APIs, no extra packages. MIT license.

الموقع التجريبي: «شركة براعة» — صفحات (الرئيسية، عن الشركة، خدماتنا، تواصل معنا) + مدونة + خدمات.

---

## التشغيل السريع (Quick start)

```bash
cp .env.example .env          # أو استخدم .env الموجود — SQLite افتراضياً
~/workspace/php8/php artisan migrate:fresh --seed
~/workspace/php8/php -S 127.0.0.1:8003 -t public
```

> ⚠️ لا تستخدم `php artisan serve` في هذه البيئة — استخدم PHP من `~/workspace/php8/php` كما في الأعلى.
> الاختبارات: `~/workspace/php8/php vendor/bin/phpunit`

ثم افتح: الموقع `http://127.0.0.1:8003` · لوحة التحكم `http://127.0.0.1:8003/admin` · توثيق API `http://127.0.0.1:8003/api-docs`

## حسابات تجريبية (Demo logins)

| الدور | البريد | كلمة المرور |
|---|---|---|
| مدير (admin) | admin@baraaapps.com | admin123 |
| محرر (editor) | editor@baraaapps.com | editor123 |
| كاتب (author) | author@baraaapps.com | author123 |

## الصلاحيات

- **مدير**: كل شيء.
- **محرر**: إنشاء/تعديل/نشر أي محتوى، اعتماد التعليقات، إدارة الوسائط والتصنيفات.
- **كاتب**: إنشاء محتواه الخاص، تعديل مسوداته فقط، وإرسالها للمراجعة (لا ينشر ولا يمس محتوى الآخرين).

## سير النشر

الحالات: `draft` (مسودة) ← `review` (قيد المراجعة) ← `published` (منشور)، إضافة إلى `scheduled` (مجدول) مع `published_at` مستقبلي. أمر النشر المجدول:

```bash
~/workspace/php8/php artisan cms:publish-scheduled
```

## واجهة API — ملخص (API summary)

القاعدة: `/api/v1` — كل الردود JSON. القوائم تعيد `{data: [...], meta: {total, per_page, current_page}}`.

| الطلب | الوصف |
|---|---|
| `GET /api/v1/posts` | المقالات المنشورة (`?category&tag&search&per_page`) |
| `GET /api/v1/posts/{slug}` | مقال واحد |
| `GET /api/v1/pages` | الصفحات المنشورة |
| `GET /api/v1/pages/{slug}` | صفحة واحدة |
| `GET /api/v1/contents?type=service` | محتوى أي نوع (`?type&category&slug&search`) |
| `GET /api/v1/contents/{slug}` | محتوى واحد |
| `GET /api/v1/media` | الوسائط |
| `GET /api/v1/categories` | التصنيفات |
| `GET /api/v1/tags` | الوسوم |

**المحتوى المنشور فقط** يظهر للعامة. للمسودات:

```bash
curl -H "Authorization: Bearer cms_xxx" "http://127.0.0.1:8003/api/v1/posts?include_drafts=1"
```

التوكن يُنشأ من لوحة التحكم ← «توكنات API» (يبدأ بـ `cms_` + 40 حرفاً، يُخزَّن مشفّراً sha256، ويُعرض **مرة واحدة** فقط). التوكن غير الصالح يُتجاهل وتُعاد المنشورة فقط. التوثيق الكامل مع أمثلة curl وJSON في صفحة `/api-docs`.

مثال على عنصر:

```json
{
  "id": 1,
  "title": "كيف تبني متجرك الإلكتروني الأول",
  "slug": "كيف-تبني-متجرك-الإلكتروني-الأول",
  "type": "post",
  "status": "published",
  "excerpt": "…",
  "blocks": [{"type": "heading", "data": {"text": "…", "level": 2}}],
  "data": [],
  "published_at": "2026-01-02",
  "author": {"id": 1, "name": "مدير الموقع"},
  "categories": [{"id": 1, "name": "أخبار", "slug": "أخبار"}],
  "tags": [{"id": 1, "name": "براعة", "slug": "براعة"}]
}
```

## البنية

- أنواع المحتوى: `page` و `post` (مدمجان) + `service` (مخصص: icon, price_from, duration, featured).
- الكتل (blocks): paragraph, heading, image, quote, list, gallery, button, divider — تُخزَّن JSON في `contents.blocks`.
- السلاقات (slugs) عربية بالكامل — لا تُفقَد الحروف العربية.
- الوسائط: ملفات في `public/media/{Y}/{m}/` + صور SVG توضيحية مولّدة في `public/media/seed/`.
- الإعدادات: `site.name` و `site.description` وغيرها في جدول `settings`.

## الترخيص

MIT — انظر ملف [LICENSE](LICENSE).
