<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class MediaController extends Controller
{
    public function __construct(protected MediaService $mediaService)
    {
        //
    }

    /**
     * Media management is admin + editor only. Worker 4 owns the `role`
     * middleware, so the guard lives here until then. While the `role`
     * column does not exist yet, any authenticated user may proceed.
     */
    protected function authorizeMedia(): void
    {
        $user = Auth::user();

        if ($user && $user->getAttribute('role') !== null && ! in_array($user->role, ['admin', 'editor'], true)) {
            abort(403, 'ليس لديك صلاحية لإدارة الوسائط.');
        }
    }

    /**
     * Grid of media with search + folder filter.
     */
    public function index(Request $request): View
    {
        $this->authorizeMedia();

        $query = Media::query()->latest();

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', '%' . $search . '%')
                    ->orWhere('filename', 'like', '%' . $search . '%')
                    ->orWhere('alt', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('folder')) {
            $query->where('folder', $request->string('folder')->toString());
        }

        $media = $query->paginate(24)->withQueryString();
        $folders = Media::query()->whereNotNull('folder')->distinct()->pluck('folder')->sort()->values();

        return view('admin.media.index', [
            'media' => $media,
            'folders' => $folders,
            'search' => $request->string('q')->toString(),
            'folder' => $request->string('folder')->toString(),
        ]);
    }

    /**
     * Upload a new media file.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMedia();

        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,svg,gif|max:5120',
            'folder' => 'nullable|string|max:100',
            'alt' => 'nullable|string|max:255',
        ], [
            'file.required' => 'اختر ملفًا للرفع.',
            'file.mimes' => 'نوع الملف غير مسموح به. الأنواع المسموحة: jpg, jpeg, png, webp, svg, gif.',
            'file.max' => 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).',
        ]);

        $media = $this->mediaService->store(
            $request->file('file'),
            $request->input('folder'),
            $request->user()
        );

        if ($request->filled('alt')) {
            $media->update(['alt' => $request->string('alt')->toString()]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', 'تم رفع الملف بنجاح.');
    }

    /**
     * Update the alt text of a media record.
     */
    public function update(Request $request, Media $media): RedirectResponse
    {
        $this->authorizeMedia();

        $request->validate([
            'alt' => 'nullable|string|max:255',
        ]);

        $media->update(['alt' => $request->input('alt')]);

        return redirect()->route('admin.media.index')
            ->with('success', 'تم تحديث النص البديل بنجاح.');
    }

    /**
     * Delete a media record + file (refuses when used by published content).
     */
    public function destroy(Media $media): RedirectResponse
    {
        $this->authorizeMedia();

        try {
            $this->mediaService->delete($media);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.media.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.media.index')
            ->with('success', 'تم حذف الملف بنجاح.');
    }
}
