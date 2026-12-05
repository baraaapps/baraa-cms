@extends('layouts.theme')

@section('title', $post->title)
@section('meta_description', $post->meta_description ?? $post->excerpt ?? '')

@section('content')
<article class="article">
    <header class="article-head">
        @if($post->categories->isNotEmpty())
            <a class="chip" href="{{ route('theme.category', $post->categories->first()->slug) }}">{{ $post->categories->first()->name }}</a>
        @endif
        <h1>{{ $post->title }}</h1>
        <div class="meta" style="justify-content:center">
            @if($post->author)
                <span>بقلم {{ $post->author->name }}</span>
            @endif
            <time>{{ optional($post->published_at)->format('Y-m-d') ?? $post->created_at->format('Y-m-d') }}</time>
        </div>
    </header>

    @include('public.partials.placeholder', ['title' => $post->title, 'class' => 'ph-hero'])

    <div class="article-body" style="margin-top:24px">
        {!! $renderedBlocks !!}

        @if($post->tags->isNotEmpty())
            <div class="tags-row">
                @foreach($post->tags as $tag)
                    <a class="chip" href="{{ route('theme.tag', $tag->slug) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</article>

@if($related->isNotEmpty())
<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head"><h2>مقالات ذات صلة</h2></div>
        <div class="grid">
            @foreach($related as $relatedPost)
                @include('public.partials.post-card', ['post' => $relatedPost])
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="comments">
    <h2>التعليقات ({{ $comments->count() }})</h2>

    @forelse($comments as $comment)
        <div class="comment">
            <div class="comment-head">
                <strong>{{ $comment->author_name }}</strong>
                <time>{{ $comment->created_at->format('Y-m-d') }}</time>
            </div>
            <p>{{ $comment->body }}</p>
        </div>
    @empty
        <p>لا توجد تعليقات بعد — كن أول من يعلق.</p>
    @endforelse

    <form class="comment-form" action="{{ url('/comments') }}" method="POST">
        @csrf
        <input type="hidden" name="content_id" value="{{ $post->id }}">
        <h3>أضف تعليقاً</h3>
        <p class="form-note">تعليقك يظهر بعد مراجعته من فريق التحرير.</p>
        <div class="form-row">
            <div class="field">
                <label for="author_name">الاسم</label>
                <input id="author_name" type="text" name="author_name" required maxlength="255">
            </div>
            <div class="field">
                <label for="author_email">البريد الإلكتروني</label>
                <input id="author_email" type="email" name="author_email" required maxlength="255">
            </div>
        </div>
        <div class="field">
            <label for="body">التعليق</label>
            <textarea id="body" name="body" rows="4" required></textarea>
        </div>
        <button class="btn" type="submit">إرسال التعليق</button>
    </form>
</section>
@endsection
