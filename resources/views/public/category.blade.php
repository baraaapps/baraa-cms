@extends('layouts.theme')

@section('title', 'تصنيف: ' . $category->name)

@section('content')
<section class="page-head">
    <div class="container">
        <h1>{{ $category->name }}</h1>
        @if($category->description)
            <p>{{ $category->description }}</p>
        @endif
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
            <div class="empty">لا توجد مقالات في هذا التصنيف بعد.</div>
        @endif
    </div>
</section>
@endsection
