@extends('layouts.admin')

@section('title', 'مراجعات: ' . $content->title)

@section('content')
<div class="page-head">
    <h1>مراجعات: {{ $content->title }}</h1>
    <p>كل تعديل على العنوان أو الكتل أو الحالة يُحفظ كمراجعة قبل تطبيقه، ويمكن استعادته من هنا.</p>
    <a href="{{ route('admin.contents.edit', $content) }}" class="btn">رجوع إلى التعديل</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($revisions->isEmpty())
    <div class="empty-state">
        <p>لا توجد مراجعات بعد — ستظهر هنا أول مراجعة عند أول تعديل.</p>
    </div>
@else
    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>العنوان</th>
                    <th>الحالة</th>
                    <th>بواسطة</th>
                    <th>ملاحظة</th>
                    <th>التاريخ</th>
                    <th>إجراء</th>
                </tr>
            </thead>
            <tbody>
                @foreach($revisions as $revision)
                    <tr>
                        <td>{{ $revision->id }}</td>
                        <td>{{ $revision->title }}</td>
                        <td>{{ \App\Models\Content::statusLabels()[$revision->status] ?? $revision->status }}</td>
                        <td>{{ $revision->user?->name ?? '—' }}</td>
                        <td>{{ $revision->note ?? '—' }}</td>
                        <td>{{ $revision->created_at->format('Y-m-d H:i') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.contents.revisions.restore', [$content, $revision]) }}" class="inline-form">
                                @csrf
                                <button type="submit" class="btn btn-sm" onclick="return confirm('استعادة هذه المراجعة؟ سيتم حفظ الحالة الحالية كمراجعة جديدة أولًا.')">استعادة</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
