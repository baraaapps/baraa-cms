@extends('layouts.admin')

@section('title', 'الوسائط')

@section('content')
<div class="media-page" dir="rtl">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
        <h1>الوسائط</h1>
        <span>{{ $media->total() }} ملف</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:.75rem 1rem;border-radius:.5rem;margin-bottom:1rem;">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:.75rem 1rem;border-radius:.5rem;margin-bottom:1rem;">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:.75rem 1rem;border-radius:.5rem;margin-bottom:1rem;">
            <ul style="margin:0;padding-right:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Upload form --}}
    <form action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data"
          style="background:#fff;border:1px solid #e5e7eb;border-radius:.75rem;padding:1rem;margin-bottom:1.5rem;">
        @csrf
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end;">
            <div>
                <label for="file" style="display:block;font-weight:600;margin-bottom:.25rem;">اختر ملفًا</label>
                <input type="file" name="file" id="file" required accept=".jpg,.jpeg,.png,.webp,.svg,.gif">
                <small style="display:block;color:#6b7280;margin-top:.25rem;">الأنواع المسموحة: jpg, jpeg, png, webp, svg, gif — الحد الأقصى 5 ميجابايت</small>
            </div>
            <div>
                <label for="folder" style="display:block;font-weight:600;margin-bottom:.25rem;">المجلد</label>
                <input type="text" name="folder" id="folder" value="{{ old('folder') }}" placeholder="مثال: مقالات"
                       style="border:1px solid #d1d5db;border-radius:.375rem;padding:.5rem;">
            </div>
            <div>
                <label for="alt" style="display:block;font-weight:600;margin-bottom:.25rem;">النص البديل</label>
                <input type="text" name="alt" id="alt" value="{{ old('alt') }}" placeholder="وصف الصورة"
                       style="border:1px solid #d1d5db;border-radius:.375rem;padding:.5rem;">
            </div>
            <button type="submit" style="background:#14b8a6;color:#fff;border:none;border-radius:.375rem;padding:.6rem 1.25rem;cursor:pointer;">رفع</button>
        </div>
    </form>

    {{-- Search + folder filter --}}
    <form action="{{ route('admin.media.index') }}" method="GET"
          style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
        <input type="search" name="q" value="{{ $search }}" placeholder="ابحث بالاسم أو النص البديل…"
               style="border:1px solid #d1d5db;border-radius:.375rem;padding:.5rem;min-width:220px;">
        <select name="folder" style="border:1px solid #d1d5db;border-radius:.375rem;padding:.5rem;">
            <option value="">كل المجلدات</option>
            @foreach ($folders as $f)
                <option value="{{ $f }}" @selected($folder === $f)>{{ $f }}</option>
            @endforeach
        </select>
        <button type="submit" style="background:#0f2a43;color:#fff;border:none;border-radius:.375rem;padding:.5rem 1.25rem;cursor:pointer;">بحث</button>
        @if ($search !== '' || $folder !== '')
            <a href="{{ route('admin.media.index') }}" style="align-self:center;color:#14b8a6;">إعادة تعيين</a>
        @endif
    </form>

    {{-- Grid of thumbnails --}}
    @if ($media->isEmpty())
        <p style="color:#6b7280;">لا توجد وسائط بعد. ارفع أول ملف من النموذج أعلاه.</p>
    @else
        <div class="media-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;">
            @foreach ($media as $item)
                <article class="media-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:.75rem;overflow:hidden;">
                    <div class="media-thumb" style="height:150px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                        @if ($item->isImage())
                            <img src="{{ $item->url }}" alt="{{ $item->alt ?? $item->original_name }}"
                                 style="max-width:100%;max-height:100%;object-fit:cover;">
                        @else
                            <span style="color:#6b7280;">{{ $item->mime }}</span>
                        @endif
                    </div>
                    <div style="padding:.75rem;">
                        <strong style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $item->original_name }}">{{ $item->original_name }}</strong>
                        <small style="color:#6b7280;display:block;margin:.25rem 0;">
                            {{ number_format($item->size / 1024, 1) }} ك.ب
                            @if ($item->width && $item->height)
                                · {{ $item->width }}×{{ $item->height }}
                            @endif
                            @if ($item->folder)
                                · المجلد: {{ $item->folder }}
                            @endif
                            · {{ $item->created_at->format('Y-m-d') }}
                        </small>
                        <div style="font-size:.85rem;color:#6b7280;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $item->path }}">{{ $item->path }}</div>

                        {{-- Alt edit --}}
                        <form action="{{ route('admin.media.update', $item) }}" method="POST" style="display:flex;gap:.5rem;margin-top:.5rem;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="alt" value="{{ $item->alt }}" placeholder="النص البديل"
                                   style="flex:1;min-width:0;border:1px solid #d1d5db;border-radius:.375rem;padding:.4rem;">
                            <button type="submit" style="background:#0f2a43;color:#fff;border:none;border-radius:.375rem;padding:.4rem .75rem;cursor:pointer;">حفظ</button>
                        </form>

                        <div style="display:flex;gap:.5rem;margin-top:.5rem;">
                            <a href="{{ $item->url }}" target="_blank" rel="noopener" style="color:#14b8a6;">عرض</a>
                            <form action="{{ route('admin.media.destroy', $item) }}" method="POST"
                                  onsubmit="return confirm('هل أنت متأكد من حذف هذا الملف؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background:none;border:none;color:#dc2626;cursor:pointer;padding:0;">حذف</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div style="margin-top:1.5rem;">
            {{ $media->links() }}
        </div>
    @endif
</div>
@endsection
