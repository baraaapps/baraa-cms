<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentRevision;
use App\Models\ContentType;
use App\Models\Tag;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function __construct(
        protected ContentService $contents,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Content::query()->with(['type', 'author'])
            ->orderByDesc('updated_at');

        // Authors only ever see their own content.
        if ($user->isAuthor()) {
            $query->where('author_id', $user->id);
        }

        if ($request->filled('status') && in_array($request->string('status'), Content::STATUSES, true)) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->whereHas('type', fn ($q) => $q->where('slug', $request->string('type')));
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search').'%');
        }

        return view('admin.contents.index', [
            'contents' => $query->paginate(15)->withQueryString(),
            'types' => ContentType::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.contents.create', [
            'types' => ContentType::orderBy('name')->get(),
            'categories' => Category::orderBy('sort_order')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'pages' => Content::ofType('page')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $content = $this->contents->create($data, $request->user());

        return redirect()
            ->route('admin.contents.edit', $content)
            ->with('success', 'تم إنشاء المحتوى بنجاح.');
    }

    public function edit(Request $request, Content $content): View
    {
        $this->authorizeEdit($request, $content);

        return view('admin.contents.edit', [
            'content' => $content->load(['type', 'categories', 'tags']),
            'types' => ContentType::orderBy('name')->get(),
            'categories' => Category::orderBy('sort_order')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'pages' => Content::ofType('page')->where('id', '!=', $content->id)->orderBy('title')->get(),
            'revisions' => $this->contents->revisions($content),
        ]);
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        $this->authorizeEdit($request, $content);

        $data = $this->validatedData($request, $content);

        $this->contents->update($content, $data);

        return redirect()
            ->route('admin.contents.edit', $content)
            ->with('success', 'تم حفظ التعديلات بنجاح.');
    }

    public function publish(Request $request, Content $content): RedirectResponse
    {
        $this->contents->publish($content, $request->user());

        return back()->with('success', 'تم نشر المحتوى.');
    }

    public function submit(Request $request, Content $content): RedirectResponse
    {
        $this->contents->submitForReview($content, $request->user());

        return back()->with('success', 'تم إرسال المحتوى للمراجعة.');
    }

    public function schedule(Request $request, Content $content): RedirectResponse
    {
        $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $this->contents->schedule(
            $content,
            $request->user(),
            \Carbon\Carbon::parse($request->string('scheduled_at'))
        );

        return back()->with('success', 'تمت جدولة المحتوى للنشر.');
    }

    public function revisions(Request $request, Content $content): View
    {
        $this->authorizeEdit($request, $content);

        return view('admin.contents.revisions', [
            'content' => $content,
            'revisions' => $this->contents->revisions($content),
        ]);
    }

    public function restoreRevision(Request $request, Content $content, ContentRevision $revision): RedirectResponse
    {
        $this->contents->restoreRevision($content, $revision, $request->user());

        return redirect()
            ->route('admin.contents.edit', $content)
            ->with('success', 'تمت استعادة المراجعة بنجاح.');
    }

    protected function authorizeEdit(Request $request, Content $content): void
    {
        if (! $request->user()->canEditContent($content)) {
            abort(403, 'ليس لديك صلاحية تعديل هذا المحتوى.');
        }
    }

    /**
     * Validate + normalize the content form payload. Blocks arrive either
     * as an array or as a JSON string from the block editor (blocks_json).
     */
    protected function validatedData(Request $request, ?Content $content = null): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:'.implode(',', Content::STATUSES)],
            'parent_id' => ['nullable', 'integer', 'exists:contents,id'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'featured_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'sort_order' => ['nullable', 'integer'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'custom_fields' => ['nullable', 'array'],
            'data' => ['nullable', 'array'],
            'published_at' => ['nullable', 'date'],
            'scheduled_at' => ['nullable', 'date'],
        ];

        if ($content === null) {
            $rules['content_type_id'] = ['required', 'integer', 'exists:content_types,id'];
        }

        $data = $request->validate($rules);

        $blocks = $request->input('blocks', $request->input('blocks_json'));
        if (is_string($blocks)) {
            $decoded = json_decode($blocks, true);
            $blocks = is_array($decoded) ? $decoded : [];
        }
        $data['blocks'] = is_array($blocks) ? array_values($blocks) : [];

        return $data;
    }
}
