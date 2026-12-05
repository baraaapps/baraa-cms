@extends('layouts.theme')

@section('title', $page->title)
@section('meta_description', $page->meta_description ?? $page->excerpt ?? '')

@section('content')
<article class="article">
    <header class="article-head">
        <h1>{{ $page->title }}</h1>
        @if($page->excerpt)
            <p style="color:var(--muted)">{{ $page->excerpt }}</p>
        @endif
    </header>

    <div class="article-body">
        {!! $renderedBlocks !!}
    </div>
</article>
@endsection
