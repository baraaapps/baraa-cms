<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TaxonomyApiController extends Controller
{
    /** GET /api/v1/categories */
    public function categories(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', config('cms.api.default_per_page', 15)), (int) config('cms.api.max_per_page', 100)));

        if (! Schema::hasTable('categories')) {
            return $this->emptyList($perPage);
        }

        $rows = DB::table('categories')->orderBy('sort_order')->orderBy('name')->paginate($perPage);

        $data = $rows->getCollection()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'slug' => $r->slug,
            'description' => $r->description ?? null,
            'contents_count' => $this->countContents('category_content', 'category_id', $r->id),
        ])->values();

        return $this->listResponse($data, $rows);
    }

    /** GET /api/v1/tags */
    public function tags(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', config('cms.api.default_per_page', 15)), (int) config('cms.api.max_per_page', 100)));

        if (! Schema::hasTable('tags')) {
            return $this->emptyList($perPage);
        }

        $rows = DB::table('tags')->orderBy('name')->paginate($perPage);

        $data = $rows->getCollection()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'slug' => $r->slug,
            'contents_count' => $this->countContents('content_tag', 'tag_id', $r->id),
        ])->values();

        return $this->listResponse($data, $rows);
    }

    protected function countContents(string $pivot, string $key, int $id): int
    {
        if (! Schema::hasTable($pivot) || ! Schema::hasTable('contents')) {
            return 0;
        }

        return DB::table($pivot)
            ->join('contents', 'contents.id', '=', $pivot . '.content_id')
            ->where($pivot . '.' . $key, $id)
            ->where('contents.status', 'published')
            ->count();
    }

    protected function listResponse($data, $paginator): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
            ],
        ]);
    }

    protected function emptyList(int $perPage): JsonResponse
    {
        return response()->json([
            'data' => [],
            'meta' => ['total' => 0, 'per_page' => $perPage, 'current_page' => 1],
        ]);
    }
}
