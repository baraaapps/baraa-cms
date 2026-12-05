@extends('layouts.theme')

@section('title', 'وسم: ' . $tag->name)

@section('content')
<section class="page-head">
    <div class="container">
        <h1>#{{ $tag->name }}</h1>
        <p>مقالات موسومة بـ «{{ $tag->name }}»</p>
    </div>
</section>

<section class="section">
    <div class="container">
        @if($posts->isNotEmpty())
            <div class="grid">
                @foreach($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @endforeach
            </div>
            {{ $posts->links() }}
        @else
            <div class="empty">لا توجد مقالات بهذا الوسم بعد.</div>
        @endif
    </div>
</section>
@endsection
