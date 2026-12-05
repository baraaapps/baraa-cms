@extends('layouts.theme')

@section('title', 'المدونة')

@section('content')
<section class="page-head">
    <div class="container">
        <h1>المدونة</h1>
        <p>مقالات في التصميم والتطوير والتسويق الرقمي</p>
        @if(! empty($search))
            <p>نتائج البحث عن: «{{ $search }}»</p>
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
            <div class="empty">لا توجد مقالات مطابقة.</div>
        @endif
    </div>
</section>
@endsection
