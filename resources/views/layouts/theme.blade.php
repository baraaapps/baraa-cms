<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteName ?? config('cms.site.name', 'شركة براعة')) — {{ $siteName ?? config('cms.site.name', 'شركة براعة') }}</title>
    <meta name="description" content="@yield('meta_description', config('cms.site.description', 'شركة براعة — حلول رقمية عربية: تصميم مواقع، متاجر إلكترونية، وتحسين محركات البحث.'))">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    @stack('styles')
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="logo" href="{{ route('theme.home') }}">
            <span class="logo-mark">ب</span>
            {{ $siteName ?? config('cms.site.name', 'شركة براعة') }}
        </a>

        <nav class="main-nav" aria-label="القائمة الرئيسية">
            @if(! empty($mainMenu) && ! empty($mainMenu->sortedItems()))
                @foreach($mainMenu->sortedItems() as $item)
                    <a href="{{ $item['url'] ?? '#' }}" @if(request()->url() === url($item['url'] ?? '/')) class="active" @endif>{{ $item['label'] ?? '' }}</a>
                @endforeach
            @else
                <a href="{{ route('theme.home') }}" class="active">الرئيسية</a>
                <a href="{{ route('theme.blog') }}">المدونة</a>
            @endif
        </nav>

        <form class="header-search" action="{{ route('theme.blog') }}" method="GET" role="search">
            <input type="search" name="search" placeholder="ابحث في المدونة…" value="{{ request('search') }}" aria-label="بحث">
            <button class="btn" type="submit">بحث</button>
        </form>
    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <div>
            <h4>{{ $siteName ?? config('cms.site.name', 'شركة براعة') }}</h4>
            <p>{{ config('cms.site.description', 'شركة براعة — حلول رقمية عربية: تصميم مواقع، متاجر إلكترونية، وتحسين محركات البحث.') }}</p>
            <p>نبني مواقع وتجارب رقمية عربية بهوية خاصة.</p>
        </div>
        <div>
            <h4>روابط سريعة</h4>
            @if(! empty($mainMenu) && ! empty($mainMenu->sortedItems()))
                @foreach($mainMenu->sortedItems() as $item)
                    <p><a href="{{ $item['url'] ?? '#' }}">{{ $item['label'] ?? '' }}</a></p>
                @endforeach
            @endif
        </div>
        <div>
            <h4>المدونة</h4>
            <p><a href="{{ route('theme.blog') }}">أحدث المقالات</a></p>
            <p><a href="{{ route('theme.home') }}">الصفحة الرئيسية</a></p>
        </div>
    </div>
    <div class="footer-bottom">
        جميع الحقوق محفوظة © {{ date('Y') }} {{ $siteName ?? config('cms.site.name', 'شركة براعة') }}
    </div>
</footer>
@stack('scripts')
</body>
</html>
