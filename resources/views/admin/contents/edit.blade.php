@extends('layouts.admin')

@section('title', 'تعديل: ' . $content->title)

@section('content')
<div class="page-head">
    <h1>تعديل: {{ $content->title }}</h1>
    <p>
        <span class="badge badge-{{ $content->status }}">{{ $content->statusLabel() }}</span>
        · الرابط العام: <code dir="ltr">{{ $content->url() }}</code>
    </p>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="content-actions">
    @if($content->status === \App\Models\Content::STATUS_DRAFT)
        <form method="POST" action="{{ route('admin.contents.submit', $content) }}" class="inline-form">
            @csrf
            <button type="submit" class="btn">إرسال للمراجعة</button>
        </form>
    @endif
    @if($content->status !== \App\Models\Content::STATUS_PUBLISHED && auth()->user()->canPublish())
        <form method="POST" action="{{ route('admin.contents.publish', $content) }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-success">نشر الآن</button>
        </form>
    @endif
    @if($content->status !== \App\Models\Content::STATUS_PUBLISHED && auth()->user()->canPublish())
        <form method="POST" action="{{ route('admin.contents.schedule', $content) }}" class="inline-form">
            @csrf
            <label for="schedule_at">جدولة:</label>
            <input type="datetime-local" name="scheduled_at" id="schedule_at" required>
            <button type="submit" class="btn">جدولة النشر</button>
        </form>
    @endif
    <a href="{{ route('admin.contents.revisions', $content) }}" class="btn">سجل المراجعات ({{ $revisions->count() }})</a>
</div>

<form method="POST" action="{{ route('admin.contents.update', $content) }}">
    @csrf
    @method('PUT')
    @include('admin.contents._form', ['content' => $content])
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
        <a href="{{ route('admin.contents.index') }}" class="btn">رجوع إلى القائمة</a>
    </div>
</form>
@endsection
