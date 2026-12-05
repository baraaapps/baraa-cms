<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'لوحة التحكم') — {{ config('cms.site.name', 'شركة براعة') }}</title>
    <link rel="stylesheet" href="{{ asset('css/cms.css') }}">
    @stack('styles')
</head>
<body class="cms-admin">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark">ب</span>
            <span class="brand-name">{{ config('cms.site.name', 'شركة براعة') }}</span>
        </div>
        <nav class="sidebar-nav">
            @php
                $nav = [
                    ['route' => 'admin.dashboard', 'label' => 'لوحة التحكم'],
                    ['route' => 'admin.contents.index', 'label' => 'المحتوى'],
                    ['route' => 'admin.types.index', 'label' => 'أنواع المحتوى'],
                    ['route' => 'admin.media.index', 'label' => 'الوسائط'],
                    ['route' => 'admin.categories.index', 'label' => 'التصنيفات والوسوم'],
                    ['route' => 'admin.comments.index', 'label' => 'التعليقات'],
                    ['route' => 'admin.menus.index', 'label' => 'القوائم'],
                    ['route' => 'admin.users.index', 'label' => 'المستخدمون'],
                    ['route' => 'admin.settings', 'label' => 'الإعدادات'],
                    ['route' => 'admin.api-tokens.index', 'label' => 'توكنات API'],
                    ['route' => 'api.docs', 'label' => 'توثيق API'],
                ];
            @endphp
            @foreach ($nav as $item)
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route']) }}"
                       class="sidebar-link {{ request()->routeIs($item['route']) || request()->routeIs($item['route'] . '.*') ? 'active' : '' }}">{{ $item['label'] }}</a>
                @endif
            @endforeach
        </nav>
        <div class="sidebar-footer">
            <a href="{{ url('/') }}" class="sidebar-link">عرض الموقع</a>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-site">{{ config('cms.site.name', 'شركة براعة') }}</div>
            <div class="topbar-meta">
                <span class="topbar-date">{{ now()->format('Y-m-d') }}</span>
                @auth
                    <span class="topbar-user">{{ auth()->user()->name }}</span>
                    <form action="{{ route('logout') }}" method="POST" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-ghost">تسجيل الخروج</button>
                    </form>
                @endauth
            </div>
        </header>

        <main class="admin-content">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
