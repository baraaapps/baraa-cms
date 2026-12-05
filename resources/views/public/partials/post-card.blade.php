{{-- Post card: gradient placeholder + title + excerpt + category + date --}}
<article class="card">
    @include('public.partials.placeholder', ['title' => $post->title])
    <div class="card-body">
        <div class="meta">
            @if($post->categories->isNotEmpty())
                <a class="chip" href="{{ route('theme.category', $post->categories->first()->slug) }}">{{ $post->categories->first()->name }}</a>
            @endif
            <time>{{ optional($post->published_at)->format('Y-m-d') ?? $post->created_at->format('Y-m-d') }}</time>
            @if($post->author)
                <span>{{ $post->author->name }}</span>
            @endif
        </div>
        <h3><a href="{{ route('theme.post', $post->slug) }}">{{ $post->title }}</a></h3>
        @if($post->excerpt)
            <p>{{ $post->excerpt }}</p>
        @endif
        <a href="{{ route('theme.post', $post->slug) }}">اقرأ المزيد ←</a>
    </div>
</article>
