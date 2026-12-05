<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->user()->canPublish()) {
            abort(403, 'ليس لديك صلاحية إدارة الوسوم.');
        }

        return view('admin.taxonomies.tags', [
            'tags' => Tag::withCount('contents')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->canPublish()) {
            abort(403, 'ليس لديك صلاحية إدارة الوسوم.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $slug = SlugService::slugify($data['name']);
        $base = $slug;
        $i = 2;
        while (Tag::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        Tag::create([
            'name' => $data['name'],
            'slug' => $slug,
        ]);

        return redirect()
            ->route('admin.tags.index')
            ->with('success', 'تم إنشاء الوسم بنجاح.');
    }
}
