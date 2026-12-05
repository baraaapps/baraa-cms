@extends('layouts.admin')

@section('title', 'إنشاء محتوى')

@section('content')
<div class="page-head">
    <h1>إنشاء محتوى جديد</h1>
</div>

<form method="POST" action="{{ route('admin.contents.store') }}">
    @csrf
    @include('admin.contents._form')
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">حفظ المحتوى</button>
        <a href="{{ route('admin.contents.index') }}" class="btn">إلغاء</a>
    </div>
</form>
@endsection
