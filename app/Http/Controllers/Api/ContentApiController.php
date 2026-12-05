<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentApiController extends Controller
{
    /**
     * GET /api/v1/posts | /api/v1/pages | /api/v1/contents
     * Filters: ?type, ?category, ?slug, ?tag, ?search, ?per_page
     * Public: only published. With a valid token + ?include_drafts=1,
     * drafts/review/scheduled are included when the token may view drafts.
     */
    public function index(Request $request, ?string $type = null): JsonResponse
    {
        $perPage = $this->perPage($request);

        if (! Schema::hasTable('contents')) {
            return $this->listResponse(collect(), 0, $perPage, 1);
        }

        $query = $this->baseQuery($request, $type);

        $total = (clone $query)->count();
        $rows = $query->paginate($perPage);

        $data = $rows->getCollection()->map(fn ($row) => $this->transform($row))->values();

        return $this->listResponse($data, $total, $perPage, $rows->currentPage());
    }

    /** GET /api/v1/posts/{slug} | /api/v1/pages/{slug} | /api/v1/contents/{slug} */
    public function show(Request $request, string $slug, ?string $type = null): JsonResponse
    {
        if (! Schema::hasTable('contents')) {
            return response()->json(['message' => 'غير موجود'], 404);
        }

        $row = $this->baseQuery($request, $type)
            ->where('contents.slug', $slug)
            ->first();

        if (! $row) {
            return response()->json(['message' => 'غير موجود'], 404);
        }

        return response()->json(['data' => $this->transform($row)]);
    }

    protected function baseQuery(Request $request, ?string $type = null)
    {
        $includeDrafts = $request->boolean('include_drafts')
            && (bool) $request->attributes->get('api_can_view_drafts', false);

        $query = DB::table('contents')
            ->select('contents.*')
            ->orderByDesc('contents.published_at')
            ->orderByDesc('contents.id');

        if (Schema::hasTable('content_types')) {
            $query->addSelect('content_types.slug as type_slug')
                ->leftJoin('content_types', 'content_types.id', '=', 'contents.content_type_id');
        }

        if (! $includeDrafts) {
            $query->where(function ($q) {
                $q->where('contents.status', 'published')
                    ->orWhere(function ($q2) {
                        $q2->where('contents.status', 'scheduled')
                            ->where('contents.published_at', '<=', now());
                    });
            });
        }

        $typeFilter = $type ?? $request->route('type') ?? $request->query('type');
        if ($typeFilter && Schema::hasTable('content_types')) {
            $query->where('content_types.slug', $typeFilter);
        }

        if ($request->filled('slug')) {
            $query->where('contents.slug', $request->query('slug'));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('contents.title', 'like', $search)
                    ->orWhere('contents.excerpt', 'like', $search);
            });
        }

        if ($request->filled('category') && Schema::hasTable('categories') && Schema::hasTable('category_content')) {
            $query->whereExists(function ($q) use ($request) {
                $q->select(DB::raw(1))
                    ->from('category_content')
                    ->join('categories', 'categories.id', '=', 'category_content.category_id')
                    ->whereColumn('category_content.content_id', 'contents.id')
                    ->where('categories.slug', $request->query('category'));
            });
        }

        if ($request->filled('tag') && Schema::hasTable('tags') && Schema::hasTable('content_tag')) {
            $query->whereExists(function ($q) use ($request) {
                $q->select(DB::raw(1))
                    ->from('content_tag')
                    ->join('tags', 'tags.id', '=', 'content_tag.tag_id')
                    ->whereColumn('content_tag.content_id', 'contents.id')
                    ->where('tags.slug', $request->query('tag'));
            });
        }

        return $query;
    }

    protected function transform(object $row): array
    {
        $type = $row->type_slug ?? null;
        if (! $type && Schema::hasTable('content_types') && isset($row->content_type_id)) {
            $type = DB::table('content_types')->where('id', $row->content_type_id)->value('slug');
        }

        $author = null;
        if (isset($row->author_id)) {
            $authorRow = DB::table('users')->where('id', $row->author_id)->first();
            if ($authorRow) {
                $author = ['id' => $authorRow->id, 'name' => $authorRow->name];
            }
        }

        return [
            'id' => $row->id,
            'title' => $row->title,
            'slug' => $row->slug,
            'type' => $type,
            'status' => $row->status,
            'excerpt' => $row->excerpt ?? null,
            'blocks' => $this->decodeJson($row->blocks ?? null),
            'data' => $this->decodeJson($row->data ?? null),
            'published_at' => $row->published_at ? substr((string) $row->published_at, 0, 10) : null,
            'author' => $author,
            'categories' => $this->taxonomyFor($row->id, 'category_content', 'categories'),
            'tags' => $this->taxonomyFor($row->id, 'content_tag', 'tags'),
        ];
    }

    protected function taxonomyFor(int $contentId, string $pivot, string $table): array
    {
        if (! Schema::hasTable($pivot) || ! Schema::hasTable($table)) {
            return [];
        }

        $key = $table === 'categories' ? 'category_id' : 'tag_id';

        return DB::table($pivot)
            ->join($table, $table . '.id', '=', $pivot . '.' . $key)
            ->where($pivot . '.content_id', $contentId)
            ->orderBy($table . '.name')
            ->get([$table . '.id', $table . '.name', $table . '.slug'])
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'slug' => $r->slug])
            ->all();
    }

    protected function decodeJson($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (! $value) {
            return [];
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', config('cms.api.default_per_page', 15));
        $max = (int) config('cms.api.max_per_page', 100);

        return max(1, min($perPage, $max));
    }

    protected function listResponse($data, int $total, int $perPage, int $currentPage): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
            ],
        ]);
    }
}
