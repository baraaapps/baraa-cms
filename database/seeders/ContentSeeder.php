<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ContentTypeSeeder::class, TaxonomySeeder::class]);

        $admin = $this->user('admin@baraaapps.com', 'مدير الموقع', 'admin', 'admin123');
        $author = $this->user('author@baraaapps.com', 'كاتب المحتوى', 'author', 'author123');

        $service = app(ContentService::class);

        $this->seedPages($service, $admin);
        $this->seedPosts($service, $author);
        $this->seedServices($service, $admin);
    }

    protected function user(string $email, string $name, string $role, string $password): User
    {
        $attributes = [
            'name' => $name,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ];

        if (Schema::hasColumn('users', 'role')) {
            $attributes['role'] = $role;
        }

        return User::firstOrCreate(['email' => $email], $attributes);
    }

    /**
     * Media id, only when the media table/record actually exists
     * (Worker 3 seeds media 1–6; this seeder must also run clean without it).
     */
    protected function mediaId(int $id): ?int
    {
        if (! class_exists(\App\Models\Media::class) || ! Schema::hasTable('media')) {
            return null;
        }

        return \App\Models\Media::whereKey($id)->exists() ? $id : null;
    }

    /**
     * An image block when the media exists, otherwise a paragraph fallback
     * so the seeded content still reads well.
     */
    protected function imageBlock(int $mediaId, string $fallbackText): array
    {
        $id = $this->mediaId($mediaId);

        if ($id !== null) {
            return ['type' => 'image', 'data' => ['media_id' => $id]];
        }

        return ['type' => 'paragraph', 'data' => ['text' => $fallbackText]];
    }

    protected function seedPages(ContentService $service, User $admin): void
    {
        $galleryIds = array_values(array_filter([
            $this->mediaId(1),
            $this->mediaId(2),
            $this->mediaId(3),
        ]));

        $homeBlocks = [
            ['type' => 'heading', 'data' => ['text' => 'نبني حضورك الرقمي باحترافية', 'level' => 2]],
            ['type' => 'paragraph', 'data' => ['text' => 'شركة براعة — شريكك في تصميم المواقع وتطوير المتاجر الإلكترونية وتحسين محركات البحث، بخبرة تتجاوز اثني عشر عامًا وأكثر من ألف وخمسمئة مشروع منجز.']],
            ['type' => 'button', 'data' => ['text' => 'اطلب استشارتك المجانية', 'url' => '/تواصل-معنا']],
        ];

        if ($galleryIds !== []) {
            $homeBlocks[] = ['type' => 'gallery', 'data' => ['media_ids' => $galleryIds]];
        }

        $homeBlocks[] = ['type' => 'paragraph', 'data' => ['text' => 'نؤمن أن الموقع الناجح يبدأ من فهم عملك وجمهورك، ثم يترجم إلى تجربة رقمية سريعة وجميلة وقابلة للنمو.']];

        $this->createContent($service, $admin, 'page', [
            'title' => 'الرئيسية',
            'excerpt' => 'شركة براعة — حلول رقمية عربية: تصميم مواقع، متاجر إلكترونية، وتحسين محركات البحث.',
            'blocks' => $homeBlocks,
            'status' => Content::STATUS_PUBLISHED,
            'published_at' => now()->subDays(30),
        ]);

        $this->createContent($service, $admin, 'page', [
            'title' => 'عن الشركة',
            'excerpt' => 'تعرّف على قصة شركة براعة وفريقها وقيمها.',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'من نحن؟', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'براعة شركة رقمية سعودية تأسست لتقديم حلول ويب عربية أصيلة، تجمع بين جمال التصميم وقوة التقنية. نعمل مع روّاد الأعمال والشركات الناشئة والمؤسسات الكبيرة لتحويل أفكارهم إلى منتجات رقمية ناجحة.']],
                ['type' => 'quote', 'data' => ['text' => 'التصميم الجيّد ليس ما تراه العين فقط، بل ما يجعل المنتج يعمل بسلاسة.', 'cite' => 'فريق براعة']],
                $this->imageBlock(4, 'فريق براعة يعمل على مشاريع عملائه بشغف ودقة في كل التفاصيل.'),
                ['type' => 'paragraph', 'data' => ['text' => 'قيمنا: الشفافية مع العميل، الجودة قبل السرعة، والتعلم المستمر من كل مشروع.']],
            ],
            'status' => Content::STATUS_PUBLISHED,
            'published_at' => now()->subDays(29),
        ]);

        $servicesPage = $this->createContent($service, $admin, 'page', [
            'title' => 'خدماتنا',
            'excerpt' => 'خدمات براعة: تصميم المواقع، تطوير المتاجر، وتحسين محركات البحث.',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'ماذا نقدم لك؟', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'ثلاث خدمات أساسية تغطي رحلتك الرقمية كاملة: من الفكرة والتصميم، إلى التطوير والإطلاق، ثم النمو والظهور في محركات البحث.']],
                ['type' => 'list', 'data' => ['ordered' => false, 'items' => ['تصميم مواقع عصرية وسريعة', 'تطوير متاجر إلكترونية متكاملة', 'تحسين محركات البحث والمحتوى العربي']]],
            ],
            'status' => Content::STATUS_PUBLISHED,
            'published_at' => now()->subDays(28),
        ]);

        $this->createContent($service, $admin, 'page', [
            'title' => 'تصميم المواقع',
            'excerpt' => 'خدمة تصميم المواقع — واجهات عربية أصيلة وتجربة استخدام ممتازة.',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'تصميم المواقع', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'نصمم مواقع تعبّر عن هويتك وتحوّل الزائر إلى عميل: واجهات عربية أصيلة، سرعة تحميل عالية، وتجربة استخدام مدروسة على كل الأجهزة.']],
                ['type' => 'list', 'data' => ['ordered' => true, 'items' => ['دراسة الهوية والجمهور', 'تصميم النماذج الأولية', 'التطوير والاختبار', 'الإطلاق والمتابعة']]],
            ],
            'status' => Content::STATUS_PUBLISHED,
            'published_at' => now()->subDays(27),
            'parent_id' => $servicesPage->id,
        ]);

        $this->createContent($service, $admin, 'page', [
            'title' => 'تواصل معنا',
            'excerpt' => 'تواصل مع فريق براعة لمناقشة مشروعك القادم.',
            'blocks' => [
                ['type' => 'heading', 'data' => ['text' => 'يسعدنا سماعك', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'أخبرنا عن مشروعك وسنرد عليك خلال يوم عمل واحد. يمكنك مراسلتنا مباشرة أو الاتصال بنا على الرقم الموحد.']],
                ['type' => 'button', 'data' => ['text' => 'راسلنا الآن', 'url' => 'mailto:info@baraaapps.com']],
            ],
            'status' => Content::STATUS_PUBLISHED,
            'published_at' => now()->subDays(26),
        ]);
    }

    protected function seedPosts(ContentService $service, User $author): void
    {
        $posts = [
            [
                'title' => 'كيف تبني متجرك الإلكتروني الأول',
                'excerpt' => 'خطوات عملية لبناء متجرك الإلكتروني الأول من الفكرة حتى أول عملية بيع.',
                'categories' => ['مقالات'],
                'tags' => ['تجارة إلكترونية', 'براعة'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'ابدأ من العميل لا من المنتج', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'أكثر الأخطاء شيوعًا عند بناء متجر إلكتروني هو البدء من المنتجات قبل فهم العميل. اسأل نفسك: من يشتري؟ ولماذا يشتري منك أنت بالذات؟ الإجابة تحدد كل شيء بعد ذلك: التصميم، الأسعار، وحتى طريقة الشحن.']],
                    $this->imageBlock(1, 'متجر إلكتروني ناجح يبدأ من فهم العميل واحتياجاته قبل أي شيء آخر.'),
                    ['type' => 'heading', 'data' => ['text' => 'خمس خطوات عملية', 'level' => 3]],
                    ['type' => 'list', 'data' => ['ordered' => true, 'items' => ['حدّد جمهورك وشريحتك بدقة', 'اختر منصة تناسب ميزانيتك وخططك', 'صمّم تجربة شراء بسيطة وسريعة', 'جهّز طرق الدفع والشحن الموثوقة', 'أطلق نسخة أولية وتعلّم من العملاء']]],
                    ['type' => 'quote', 'data' => ['text' => 'المتجر الناجح لا يُبنى في يوم، لكنه يُبنى بخطوات صحيحة كل يوم.', 'cite' => 'فريق براعة']],
                    ['type' => 'paragraph', 'data' => ['text' => 'بعد الإطلاق راقب الأرقام: نسبة التحويل، المنتجات الأكثر مشاهدة، ونقاط تسرّب العملاء من سلة الشراء. هذه الأرقام هي خريطتك للتحسين المستمر.']],
                ],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(20),
            ],
            [
                'title' => 'أساسيات تحسين محركات البحث بالعربية',
                'excerpt' => 'دليل عملي لتحسين ظهور موقعك العربي في نتائج البحث.',
                'categories' => ['تقنية'],
                'tags' => ['تحسين محركات البحث', 'براعة'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'لماذا المحتوى العربي مختلف؟', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'تحسين محركات البحث بالعربية له خصوصية: تعدد اللهجات، وتشابه الكلمات، وقلة المحتوى الجيّد مقارنة بالإنجليزية. وهذه فرصة: من يكتب محتوى عربيًا أصيلًا ومفيدًا يتصدر نتائج البحث أسرع مما يتوقع.']],
                    ['type' => 'list', 'data' => ['ordered' => false, 'items' => ['ابحث عن الكلمات التي يستخدمها جمهورك فعلًا', 'اكتب عناوين واضحة تجيب عن سؤال الباحث', 'اهتم بسرعة الموقع وتجربة الجوال', 'اربط مقالاتك ببعضها بروابط داخلية ذكية']]],
                    ['type' => 'quote', 'data' => ['text' => 'أفضل استراتيجية للسيو هي كتابة محتوى يستحقه القارئ.', 'cite' => 'فريق براعة']],
                    ['type' => 'paragraph', 'data' => ['text' => 'لا تنسَ البيانات المنظمة والعناوين الوصفية؛ فهي تساعد محركات البحث على فهم صفحاتك وعرضها بشكل أجمل في النتائج.']],
                ],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(18),
            ],
            [
                'title' => 'لماذا التصميم العربي يحتاج هوية خاصة',
                'excerpt' => 'التصميم العربي ليس ترجمة للتصميم الغربي؛ له قواعده وجمالياته.',
                'categories' => ['تصميم'],
                'tags' => ['تصميم عربي', 'براعة'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'الخط العربي روح التصميم', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'الخط العربي ليس مجرد حروف، بل هوية بصرية كاملة. اختيار الخط المناسب يغيّر إحساس الموقع بالكامل، من الرسمية إلى الودّ، ومن التراث إلى الحداثة.']],
                    $this->imageBlock(2, 'الخط العربي يمنح التصميم هوية لا تشبه أي تصميم آخر.'),
                    ['type' => 'paragraph', 'data' => ['text' => 'كذلك اتجاه القراءة من اليمين إلى اليسار يفرض قواعد تخطيط مختلفة: موضع الشعار، اتجاه الحركة البصرية، ومواضع الأزرار. من يتجاهل ذلك يقدّم تجربة مرتبكة للمستخدم العربي.']],
                ],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(15),
            ],
            [
                'title' => 'دليل المبتدئين إلى لارافيل',
                'excerpt' => 'ابدأ رحلتك مع إطار العمل لارافيل خطوة بخطوة.',
                'categories' => ['تقنية'],
                'tags' => ['لارافيل', 'براعة'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'ما هو لارافيل؟', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'لارافيل إطار عمل PHP حديث يجعل بناء تطبيقات الويب أسرع وأنظف، بفضل أدواته الجاهزة: التوجيه، قواعد البيانات، المصادقة، والقوالب. وهو الخيار الأول لكثير من الفرق العربية.']],
                    ['type' => 'list', 'data' => ['ordered' => true, 'items' => ['ثبّت PHP وComposer على جهازك', 'أنشئ مشروعك الأول بأمر واحد', 'تعرّف على المسارات والمتحكمات', 'ابنِ أول نموذج وقاعدة بيانات']]],
                    ['type' => 'paragraph', 'data' => ['text' => 'أفضل طريقة لتعلم لارافيل هي بناء مشروع حقيقي صغير: مدونة، متجر بسيط، أو لوحة إدارة. النظرية وحدها لا تكفي.']],
                ],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(12),
            ],
            [
                'title' => 'الذكاء الاصطناعي في خدمة المحتوى العربي',
                'excerpt' => 'كيف يساعدك الذكاء الاصطناعي في كتابة محتوى عربي أفضل؟',
                'categories' => ['تقنية', 'مقالات'],
                'tags' => ['براعة'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'مساعد لا بديل', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'الذكاء الاصطناعي أداة قوية للكاتب العربي: يقترح العناوين، يلخّص الأبحاث، ويساعد في التدقيق اللغوي. لكنه لا يفهم جمهورك ولا تجربتك، وهنا يبقى دور الإنسان أساسيًا.']],
                    ['type' => 'quote', 'data' => ['text' => 'استخدم الذكاء الاصطناعي لتسريع عملك، لا لاستبدال تفكيرك.', 'cite' => 'فريق براعة']],
                    $this->imageBlock(5, 'الذكاء الاصطناعي شريك للكاتب العربي في كل مراحل العمل.'),
                    ['type' => 'paragraph', 'data' => ['text' => 'القاعدة الذهبية: راجع كل ما ينتجه الذكاء الاصطناعي، وصحّح الحقائق، وأضف لمستك وصوتك الخاص قبل النشر.']],
                ],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(9),
            ],
            [
                'title' => 'أخطاء شائعة في صفحات الهبوط',
                'excerpt' => 'سبعة أخطاء تقتل التحويل في صفحات الهبوط وكيف تتجنبها.',
                'categories' => ['تصميم', 'مقالات'],
                'tags' => ['تصميم عربي', 'تجارة إلكترونية'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'الخطأ الأول: رسالة غير واضحة', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'إذا لم يفهم الزائر خلال خمس ثوانٍ ما الذي تقدمه ولماذا يهمه، فقد خسرته. العنوان الرئيسي يجب أن يكون واضحًا ومباشرًا، بلا غموض ولا مبالغة.']],
                    ['type' => 'list', 'data' => ['ordered' => false, 'items' => ['عنوان غامض لا يشرح القيمة', 'أزرار كثيرة تشتت الانتباه', 'نموذج طويل يطلب بيانات لا لزوم لها', 'صفحة بطيئة على الجوال', 'غياب إثباتات الثقة والتقييمات']]],
                    ['type' => 'paragraph', 'data' => ['text' => 'اختبر نسختين من صفحتك دائمًا: غيّر عنصرًا واحدًا في كل مرة وقِس النتيجة. التحسين علم قبل أن يكون ذوقًا.']],
                ],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(6),
            ],
            [
                'title' => 'كيف تختار ألوان علامتك التجارية',
                'excerpt' => 'دليل سريع لاختيار لوحة ألوان تعبّر عن علامتك وتبقى في ذاكرة عملائك.',
                'categories' => ['تصميم'],
                'tags' => ['تصميم عربي'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'الألوان رسالة قبل أن تكون زينة', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'كل لون يحمل معنى نفسيًا: الأزرق ثقة واستقرار، والأخضر نمو وطمأنينة، والبرتقالي حماس وطاقة. اختر ألوانك بناءً على ما تريد أن يشعر به عميلك، لا على ذوقك الشخصي فقط.']],
                ],
                'status' => Content::STATUS_DRAFT,
            ],
            [
                'title' => 'مستقبل التجارة الإلكترونية في السعودية',
                'excerpt' => 'قراءة في أرقام السوق السعودي واتجاهاته القادمة.',
                'categories' => ['أخبار'],
                'tags' => ['تجارة إلكترونية'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'سوق ينمو بسرعة قياسية', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'تشهد التجارة الإلكترونية في السعودية نموًا متسارعًا مع انتشار الدفع الإلكتروني وثقة المستهلك المتزايدة بالتسوق عبر الإنترنت. الفرصة كبيرة لمن يبدأ اليوم بخطوات مدروسة.']],
                    $this->imageBlock(6, 'السوق السعودي من أسرع أسواق التجارة الإلكترونية نموًا في المنطقة.'),
                ],
                'status' => Content::STATUS_REVIEW,
            ],
        ];

        foreach ($posts as $post) {
            $this->createContent($service, $author, 'post', $post);
        }
    }

    protected function seedServices(ContentService $service, User $admin): void
    {
        $services = [
            [
                'title' => 'تصميم مواقع',
                'excerpt' => 'تصميم مواقع عصرية سريعة تعبّر عن هويتك وتحوّل الزائر إلى عميل.',
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'تصميم مواقع يليق بعلامتك', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'نصمم موقعك من الصفر: هوية بصرية عربية، تجربة استخدام مدروسة، وسرعة تحميل تنافس أفضل المواقع العالمية.']],
                ],
                'data' => ['icon' => '🎨', 'price_from' => 2500, 'duration' => '2-3 أسابيع', 'featured' => 'نعم'],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(25),
            ],
            [
                'title' => 'تطوير متاجر',
                'excerpt' => 'متاجر إلكترونية متكاملة: دفع، شحن، وإدارة مخزون بسهولة.',
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'متجرك الإلكتروني جاهز للبيع', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'نطوّر متجرك على أفضل المنصات مع بوابات دفع سعودية، وربط مع شركات الشحن، ولوحة تحكم عربية سهلة تدير بها كل شيء.']],
                ],
                'data' => ['icon' => '🛒', 'price_from' => 5000, 'duration' => '3-5 أسابيع', 'featured' => 'نعم'],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(24),
            ],
            [
                'title' => 'تحسين محركات البحث',
                'excerpt' => 'اظهر في النتائج الأولى عندما يبحث عملاؤك عن خدماتك.',
                'blocks' => [
                    ['type' => 'heading', 'data' => ['text' => 'الظهور في جوجل يبدأ من هنا', 'level' => 2]],
                    ['type' => 'paragraph', 'data' => ['text' => 'خدمة تحسين محركات البحث تشمل تدقيق موقعك فنيًا، وبحث الكلمات المفتاحية العربية، وبناء محتوى يتصدر النتائج ويجلب عملاء حقيقيين.']],
                ],
                'data' => ['icon' => '🔍', 'price_from' => 1500, 'duration' => 'شهري', 'featured' => 'لا'],
                'status' => Content::STATUS_PUBLISHED,
                'published_at' => now()->subDays(23),
            ],
        ];

        foreach ($services as $item) {
            $this->createContent($service, $admin, 'service', $item);
        }
    }

    /**
     * Create one content record, idempotent on (type, slug).
     */
    protected function createContent(ContentService $service, User $author, string $type, array $data): Content
    {
        $typeModel = ContentType::where('slug', $type)->firstOrFail();

        $slug = \App\Services\SlugService::slugify($data['title']);

        $existing = Content::where('content_type_id', $typeModel->id)
            ->where('slug', $slug)
            ->first();

        if ($existing) {
            return $existing;
        }

        $categories = [];
        foreach ($data['categories'] ?? [] as $name) {
            $category = Category::where('name', $name)->first();
            if ($category) {
                $categories[] = $category->id;
            }
        }

        $tags = [];
        foreach ($data['tags'] ?? [] as $name) {
            $tag = Tag::where('name', $name)->first();
            if ($tag) {
                $tags[] = $tag->id;
            }
        }

        return $service->create(array_merge($data, [
            'content_type_id' => $typeModel->id,
            'categories' => $categories,
            'tags' => $tags,
        ]), $author);
    }
}
