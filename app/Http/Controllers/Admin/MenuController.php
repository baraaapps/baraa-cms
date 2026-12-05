<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::orderBy('id')->get();

        return view('admin.menus.index', compact('menus'));
    }

    public function create()
    {
        return view('admin.menus.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.label' => ['required_with:items', 'string', 'max:255'],
            'items.*.url' => ['required_with:items', 'string', 'max:500'],
            'items.*.sort' => ['nullable', 'integer'],
        ]);

        $menu = Menu::create([
            'name' => $data['name'],
            'items' => $this->normalizeItems($data['items'] ?? []),
        ]);

        return redirect()->route('admin.menus.edit', $menu)
            ->with('success', 'تم إنشاء القائمة بنجاح.');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.edit', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.label' => ['required_with:items', 'string', 'max:255'],
            'items.*.url' => ['required_with:items', 'string', 'max:500'],
            'items.*.sort' => ['nullable', 'integer'],
        ]);

        $menu->update([
            'name' => $data['name'],
            'items' => $this->normalizeItems($data['items'] ?? []),
        ]);

        return redirect()->route('admin.menus.index')
            ->with('success', 'تم حفظ القائمة بنجاح.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return redirect()->route('admin.menus.index')
            ->with('success', 'تم حذف القائمة بنجاح.');
    }

    /**
     * Drop empty rows and re-number `sort` by position.
     */
    protected function normalizeItems(array $items): array
    {
        $clean = [];

        foreach ($items as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));

            if ($label === '' && $url === '') {
                continue;
            }

            $clean[] = [
                'label' => $label,
                'url' => $url,
                'sort' => (int) ($item['sort'] ?? count($clean) + 1),
            ];
        }

        return $clean;
    }
}
