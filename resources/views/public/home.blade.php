@extends('layouts.theme')

@section('title', $siteName ?? config('cms.site.name', 'شركة براعة'))

@section('content')
<section class="hero">
    <div class="container">
        @if(! empty($heroPage))
            <h1>{{ $heroPage->title }}</h1>
            @if($heroPage->excerpt)
                <p>{{ $heroPage->excerpt }}</p>
            @endif
        @else
            <h1>نبني حضورك الرقمي العربي</h1>
            <p>تصميم مواقع، متاجر إلكترونية، وتحسين محركات بحث — بهوية عربية أصيلة وجودة احترافية.</p>
        @endif
        <a class="btn" href="{{ route('theme.blog') }}">تصفح المدونة</a>
        <a class="btn btn-outline" href="/خدماتنا" style="color:#fff;border-color:#fff">خدماتنا</a>
    </div>
</section>

@if($services->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>خدماتنا</h2>
            <p>حلول رقمية متكاملة لشركتك أو متجرك</p>
        </div>
        <div class="services-grid">
            @foreach($services as $service)
                <div class="service-card">
                    <div class="icon">{{ mb_substr(trim($service->title), 0, 1, 'UTF-8') }}</div>
                    <h3><a href="{{ route('theme.service', $service->slug) }}">{{ $service->title }}</a></h3>
                    @if($service->excerpt)
                        <p>{{ $service->excerpt }}</p>
                    @endif
                    @php $data = $service->data ?? []; @endphp
                    @if(! empty($data['price_from']))
                        <p><strong>يبدأ من {{ $data['price_from'] }} ر.س</strong></p>
                    @endif
                    <a class="btn btn-outline" href="{{ route('theme.service', $service->slug) }}">التفاصيل</a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head">
            <h2>أحدث المقالات</h2>
            <p>من مدونة براعة</p>
        </div>
        @if($posts->isNotEmpty())
            <div class="grid">
                @foreach($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @endforeach
            </div>
            <div style="text-align:center;margin-top:32px">
                <a class="btn" href="{{ route('theme.blog') }}">جميع المقالات</a>
            </div>
        @else
            <div class="empty">لا توجد مقالات منشورة بعد.</div>
        @endif
    </div>
</section>
@endsection
