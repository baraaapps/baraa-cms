@extends('layouts.admin')

@section('title', 'تعديل القائمة')

@section('content')
<div class="page-head">
    <h1>تعديل القائمة: {{ $menu->name }}</h1>
</div>

<form action="{{ route('admin.menus.update', $menu) }}" method="POST">
    @csrf
    @method('PUT')
    @include('admin.menus.form', ['menu' => $menu])
    <button class="btn" type="submit">حفظ التغييرات</button>
    <a href="{{ route('admin.menus.index') }}">إلغاء</a>
</form>
@endsection
