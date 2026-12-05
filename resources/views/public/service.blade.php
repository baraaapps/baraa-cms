@extends('layouts.theme')

@section('title', $service->title)
@section('meta_description', $service->meta_description ?? $service->excerpt ?? '')

@section('content')
<article class="article">
    <header class="article-head">
        <h1>{{ $service->title }}</h1>
        @if($service->excerpt)
            <p style="color:var(--muted)">{{ $service->excerpt }}</p>
        @endif
        @php $data = $service->data ?? []; @endphp
        <div class="meta" style="justify-content:center">
            @if(! empty($data['price_from']))
                <span class="chip">يبدأ من {{ $data['price_from'] }} ر.س</span>
            @endif
            @if(! empty($data['duration']))
                <span class="chip">المدة: {{ $data['duration'] }}</span>
            @endif
        </div>
    </header>

    @include('public.partials.placeholder', ['title' => $service->title, 'class' => 'ph-hero'])

    <div class="article-body" style="margin-top:24px">
        {!! $renderedBlocks !!}
    </div>
</article>

@if($services->isNotEmpty())
<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head"><h2>خدمات أخرى</h2></div>
        <div class="services-grid">
            @foreach($services->where('id', '!=', $service->id) as $other)
                <div class="service-card">
                    <div class="icon">{{ mb_substr(trim($other->title), 0, 1, 'UTF-8') }}</div>
                    <h3><a href="{{ route('theme.service', $other->slug) }}">{{ $other->title }}</a></h3>
                    @if($other->excerpt)
                        <p>{{ $other->excerpt }}</p>
                    @endif
                    <a class="btn btn-outline" href="{{ route('theme.service', $other->slug) }}">التفاصيل</a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
