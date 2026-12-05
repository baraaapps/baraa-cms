@extends('layouts.admin')

@section('title', 'الوسوم')

@section('content')
<div class="page-head">
    <h1>الوسوم</h1>
    <p>وسوم المحتوى لتصنيف المقالات والخدمات وربطها ببعضها.</p>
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
                <th>عدد العناصر</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tags as $tag)
                <tr>
                    <td>{{ $tag->name }}</td>
                    <td><code dir="ltr">{{ $tag->slug }}</code></td>
                    <td>{{ $tag->contents_count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="card form-card">
    <h2>إنشاء وسم جديد</h2>
    <form method="POST" action="{{ route('admin.tags.store') }}">
        @csrf
        <div class="field">
            <label for="name">الاسم *</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">إنشاء الوسم</button>
        </div>
    </form>
</div>
@endsection
