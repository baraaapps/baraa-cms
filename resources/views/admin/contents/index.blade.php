@extends('layouts.admin')

@section('title', 'المحتوى')

@section('content')
<div class="page-head">
    <h1>المحتوى</h1>
    <p>إدارة صفحات ومقالات وخدمات الموقع.</p>
    <a href="{{ route('admin.contents.create') }}" class="btn btn-primary">+ إنشاء محتوى جديد</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<form method="GET" action="{{ route('admin.contents.index') }}" class="filters">
    <select name="type">
        <option value="">كل الأنواع</option>
        @foreach($types as $type)
            <option value="{{ $type->slug }}" @selected(request('type') === $type->slug)>{{ $type->name }}</option>
        @endforeach
    </select>
    <select name="status">
        <option value="">كل الحالات</option>
        @foreach(\App\Models\Content::statusLabels() as $value => $label)
            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="search" name="search" value="{{ request('search') }}" placeholder="ابحث بالعنوان...">
    <button type="submit" class="btn">تصفية</button>
</form>

@if($contents->isEmpty())
    <div class="empty-state">
        <p>لا يوجد محتوى بعد.</p>
        <a href="{{ route('admin.contents.create') }}" class="btn btn-primary">أنشئ أول محتوى</a>
    </div>
@else
    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>العنوان</th>
                    <th>النوع</th>
                    <th>الكاتب</th>
                    <th>الحالة</th>
                    <th>تاريخ النشر</th>
                    <th>آخر تحديث</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($contents as $content)
                    <tr>
                        <td>
                            <a href="{{ route('admin.contents.edit', $content) }}">{{ $content->title }}</a>
                            <div class="muted">/{{ $content->slug }}</div>
                        </td>
                        <td>{{ $content->type?->name }}</td>
                        <td>{{ $content->author?->name }}</td>
                        <td><span class="badge badge-{{ $content->status }}">{{ $content->statusLabel() }}</span></td>
                        <td>{{ $content->published_at?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $content->updated_at->format('Y-m-d') }}</td>
                        <td class="actions">
                            <a href="{{ route('admin.contents.edit', $content) }}" class="btn btn-sm">تعديل</a>
                            <a href="{{ route('admin.contents.revisions', $content) }}" class="btn btn-sm">المراجعات</a>
                            @if($content->status !== \App\Models\Content::STATUS_PUBLISHED && auth()->user()->canPublish())
                                <form method="POST" action="{{ route('admin.contents.publish', $content) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">نشر</button>
                                </form>
                            @endif
                            @if($content->status === \App\Models\Content::STATUS_DRAFT)
                                <form method="POST" action="{{ route('admin.contents.submit', $content) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-sm">إرسال للمراجعة</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $contents->links() }}
@endif
@endsection
