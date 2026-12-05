<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentType;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentTypeController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->user()->isAdmin() && ! $request->user()->isEditor()) {
            abort(403, 'ليس لديك صلاحية إدارة أنواع المحتوى.');
        }

        return view('admin.types.index', [
            'types' => ContentType::withCount('contents')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'إنشاء أنواع المحتوى متاح للمدير فقط.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50'],
            'fields' => ['nullable', 'array'],
            'fields.*.key' => ['required_with:fields', 'string'],
            'fields.*.label' => ['required_with:fields', 'string'],
            'fields.*.type' => ['required_with:fields', 'string', 'in:text,number,select,textarea'],
            'fields.*.required' => ['nullable', 'boolean'],
        ]);

        $fields = collect($data['fields'] ?? [])
            ->filter(fn ($f) => ! empty($f['key'] ?? null))
            ->map(fn ($f) => [
                'key' => $f['key'],
                'label' => $f['label'],
                'type' => $f['type'],
                'required' => (bool) ($f['required'] ?? false),
                'options' => $f['options'] ?? null,
            ])
            ->values()
            ->all();

        $slug = SlugService::slugify($data['name']);
        $slug = ContentType::where('slug', $slug)->exists()
            ? $slug.'-'.time()
            : $slug;

        ContentType::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'fields' => $fields,
            'is_builtin' => false,
        ]);

        return redirect()
            ->route('admin.types.index')
            ->with('success', 'تم إنشاء نوع المحتوى بنجاح.');
    }
}
