<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaApiController extends Controller
{
    /** GET /api/v1/media */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', config('cms.api.default_per_page', 15)), (int) config('cms.api.max_per_page', 100)));

        if (! Schema::hasTable('media')) {
            return response()->json([
                'data' => [],
                'meta' => ['total' => 0, 'per_page' => $perPage, 'current_page' => 1],
            ]);
        }

        $rows = DB::table('media')->orderByDesc('id')->paginate($perPage);

        $data = $rows->getCollection()->map(function ($row) {
            return [
                'id' => $row->id,
                'filename' => $row->filename,
                'original_name' => $row->original_name ?? null,
                'url' => '/' . ltrim($row->path, '/'),
                'mime' => $row->mime ?? null,
                'size' => $row->size ?? null,
                'alt' => $row->alt ?? null,
                'created_at' => isset($row->created_at) ? substr((string) $row->created_at, 0, 10) : null,
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $rows->total(),
                'per_page' => $rows->perPage(),
                'current_page' => $rows->currentPage(),
            ],
        ]);
    }
}
