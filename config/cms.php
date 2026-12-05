<?php

return [
    'site' => [
        'name' => env('CMS_SITE_NAME', 'شركة براعة'),
        'description' => 'شركة براعة — حلول رقمية عربية: تصميم مواقع، متاجر إلكترونية، وتحسين محركات البحث.',
        'language' => 'ar',
    ],
    'reading' => [
        'posts_per_page' => 9,
    ],
    'media' => [
        'max_size_kb' => 5120,
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'],
    ],
    'api' => [
        'default_per_page' => 15,
        'max_per_page' => 100,
        'rate_limit_per_minute' => 60,
    ],
];
