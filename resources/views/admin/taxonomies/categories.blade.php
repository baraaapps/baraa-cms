@extends('layouts.admin')

@section('title', 'التصنيفات')

@section('content')
<div class="page-head">
    <h1>التصنيفات</h1>
    <p>تصنيفات المحتوى — يمكن أن تكون متداخلة (تصنيف أب وتصنيفات فرعية).</p>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>الاسم</th>
                <th>الرابط</th>
                <th>الأب</th>
                <th>عدد العناصر</th>
                <th>الترتيب</th>
            </tr>
        </thead>
        <tbody>
            @foreach($categories as $category)
                <tr>
                    <td>{{ $category->name }}</td>
                    <td><code dir="ltr">{{ $category->slug }}</code></td>
                    <td>{{ $category->parent?->name ?? '—' }}</td>
                    <td>{{ $category->contents_count }}</td>
                    <td>{{ $category->sort_order }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="card form-card">
    <h2>إنشاء تصنيف جديد</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        <div class="field">
            <label for="name">الاسم *</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required>
        </div>
        <div class="field">
            <label for="description">الوصف</label>
            <textarea name="description" id="description" rows="2">{{ old('description') }}</textarea>
        </div>
        <div class="field">
            <label for="parent_id">التصنيف الأب</label>
            <select name="parent_id" id="parent_id">
                <option value="">— بدون أب —</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="sort_order">الترتيب</label>
            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', 0) }}">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">إنشاء التصنيف</button>
        </div>
    </form>
</div>
@endsection
