<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Menu;
use App\Models\Tag;
use App\Services\BlockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicController extends Controller
{
    protected BlockService $blocks;

    public function __construct(BlockService $blocks)
    {
        $this->blocks = $blocks;
    }

    /**
     * Home page: hero + latest posts grid + services section.
     */
    public function home()
    {
        $posts = $this->publishedPosts()->take($this->perPage())->get();
        $services = $this->publishedByType('service')->take(6)->get();
        $heroPage = Content::published()
            ->whereHas('type', fn ($q) => $q->where('slug', 'page'))
            ->where('slug', 'home')
            ->first();

        return view('public.home', [
            'posts' => $posts,
            'services' => $services,
            'heroPage' => $heroPage,
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Blog list (with optional ?search=).
     */
    public function blog(Request $request)
    {
        $query = $this->publishedPosts();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('excerpt', 'like', '%'.$search.'%');
            });
        }

        return view('public.blog', [
            'posts' => $query->paginate($this->perPage()),
            'search' => $search,
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Single post: /blog/{slug}
     */
    public function post(string $slug)
    {
        $post = $this->publishedPosts()->where('slug', $slug)->firstOrFail();

        return view('public.post', [
            'post' => $post,
            'renderedBlocks' => $this->blocks->render($post->blocks ?? []),
            'comments' => $post->comments()->approved()->latest()->get(),
            'related' => $this->publishedPosts()
                ->where('id', '!=', $post->id)
                ->take(3)
                ->get(),
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Single page: /{slug}
     */
    public function page(string $slug)
    {
        $page = Content::published()
            ->whereHas('type', fn ($q) => $q->where('slug', 'page'))
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.page', [
            'page' => $page,
            'renderedBlocks' => $this->blocks->render($page->blocks ?? []),
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Category archive: /category/{slug}
     */
    public function category(string $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        return view('public.category', [
            'category' => $category,
            'posts' => $this->publishedPosts()
                ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id))
                ->paginate($this->perPage()),
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Tag archive: /tag/{slug}
     */
    public function tag(string $slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        return view('public.tag', [
            'tag' => $tag,
            'posts' => $this->publishedPosts()
                ->whereHas('tags', fn ($q) => $q->where('tags.id', $tag->id))
                ->paginate($this->perPage()),
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Single service (custom content type): /services/{slug}
     */
    public function service(string $slug)
    {
        $service = $this->publishedByType('service')->where('slug', $slug)->firstOrFail();

        return view('public.service', [
            'service' => $service,
            'renderedBlocks' => $this->blocks->render($service->blocks ?? []),
            'services' => $this->publishedByType('service')->take(6)->get(),
            'siteName' => $this->siteName(),
            'mainMenu' => $this->mainMenu(),
        ]);
    }

    /**
     * Published posts, newest first.
     */
    protected function publishedPosts()
    {
        return Content::published()
            ->whereHas('type', fn ($q) => $q->where('slug', 'post'))
            ->with(['categories', 'tags', 'author'])
            ->latest('published_at')
            ->latest('id');
    }

    /**
     * Published content of a given content-type slug.
     */
    protected function publishedByType(string $typeSlug)
    {
        return Content::published()
            ->whereHas('type', fn ($q) => $q->where('slug', $typeSlug))
            ->with(['categories', 'tags', 'author'])
            ->latest('published_at')
            ->latest('id');
    }

    protected function perPage(): int
    {
        return (int) config('cms.reading.posts_per_page', 9);
    }

    protected function mainMenu(): ?Menu
    {
        return Menu::main();
    }

    /**
     * Site name from the settings table when it exists, else config.
     */
    protected function siteName(): string
    {
        if (class_exists(\App\Models\Setting::class) && Schema::hasTable('settings')) {
            $value = \App\Models\Setting::where('key', 'site.name')->value('value');

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return (string) config('cms.site.name', 'شركة براعة');
    }
}
