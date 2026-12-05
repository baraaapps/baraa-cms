@extends('layouts.admin')

@section('title', 'لوحة التحكم')

@section('content')
<div class="page-head">
    <h1>لوحة التحكم</h1>
    <p>نظرة عامة على محتوى {{ config('cms.site.name', 'شركة براعة') }}</p>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-number">{{ $totalContents }}</span>
        <span class="kpi-label">إجمالي المحتوى</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $contentsByStatus['published'] ?? 0 }}</span>
        <span class="kpi-label">منشور</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $contentsByStatus['draft'] ?? 0 }}</span>
        <span class="kpi-label">مسودة</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $contentsByStatus['review'] ?? 0 }}</span>
        <span class="kpi-label">قيد المراجعة</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $contentsByStatus['scheduled'] ?? 0 }}</span>
        <span class="kpi-label">مجدول</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $pendingComments }}</span>
        <span class="kpi-label">تعليقات بانتظار الاعتماد</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $mediaCount }}</span>
        <span class="kpi-label">ملفات الوسائط</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-number">{{ $usersCount }}</span>
        <span class="kpi-label">المستخدمون</span>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <h2>أحدث المحتوى</h2>
        @if ($latestContents->isEmpty())
            <p class="muted">لا يوجد محتوى بعد.</p>
        @else
            <ul class="plain-list">
                @foreach ($latestContents as $item)
                    <li>
                        <strong>{{ $item->title }}</strong>
                        <span class="badge badge-{{ $item->status }}">{{ $item->status }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        @if (Route::has('admin.contents.index'))
            <p><a href="{{ route('admin.contents.index') }}">عرض كل المحتوى ←</a></p>
        @endif
    </div>

    <div class="card">
        <h2>أحدث التعليقات</h2>
        @if ($recentComments->isEmpty())
            <p class="muted">لا توجد تعليقات بعد.</p>
        @else
            <ul class="plain-list">
                @foreach ($recentComments as $comment)
                    <li>
                        <strong>{{ $comment->author_name }}</strong> — {{ $comment->status }}
                        <p class="muted">{{ \Illuminate\Support\Str::limit($comment->body, 80) }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
        @if (Route::has('admin.comments.index'))
            <p><a href="{{ route('admin.comments.index') }}">إدارة التعليقات ←</a></p>
        @endif
    </div>
</div>
@endsection
