<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'site.name' => Setting::get('site.name', 'شركة براعة'),
            'site.description' => Setting::get('site.description', ''),
            'site.language' => Setting::get('site.language', 'ar'),
            'site.posts_per_page' => Setting::get('site.posts_per_page', '9'),
            'reading.homepage_type' => Setting::get('reading.homepage_type', 'page'),
            'reading.homepage_id' => Setting::get('reading.homepage_id'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:1000'],
            'site_language' => ['required', 'in:ar,en'],
            'site_posts_per_page' => ['required', 'integer', 'min:1', 'max:50'],
            'reading_homepage_type' => ['required', 'in:page,posts'],
            'reading_homepage_id' => ['nullable', 'integer'],
        ]);

        Setting::set('site.name', $validated['site_name']);
        Setting::set('site.description', $validated['site_description'] ?? '');
        Setting::set('site.language', $validated['site_language']);
        Setting::set('site.posts_per_page', $validated['site_posts_per_page']);
        Setting::set('reading.homepage_type', $validated['reading_homepage_type']);
        Setting::set('reading.homepage_id', $validated['reading_homepage_id'] ?? null);

        return back()->with('success', 'تم حفظ الإعدادات بنجاح.');
    }
}
