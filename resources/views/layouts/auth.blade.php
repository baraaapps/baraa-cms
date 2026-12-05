<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'تسجيل الدخول') — {{ config('cms.site.name', 'شركة براعة') }}</title>
    <link rel="stylesheet" href="{{ asset('css/cms.css') }}">
</head>
<body class="cms-auth">
<div class="auth-shell">
    <div class="auth-brand">
        <span class="brand-mark">ب</span>
        <span class="brand-name">{{ config('cms.site.name', 'شركة براعة') }}</span>
        <p class="brand-tagline">{{ config('cms.site.description') }}</p>
    </div>
    <div class="auth-card">
        @yield('content')
    </div>
    <p class="auth-back"><a href="{{ url('/') }}">العودة إلى الموقع</a></p>
</div>
</body>
</html>
