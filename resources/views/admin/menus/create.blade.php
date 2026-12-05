@extends('layouts.admin')

@section('title', 'قائمة جديدة')

@section('content')
<div class="page-head">
    <h1>قائمة جديدة</h1>
</div>

<form action="{{ route('admin.menus.store') }}" method="POST">
    @csrf
    @include('admin.menus.form', ['menu' => null])
    <button class="btn" type="submit">حفظ القائمة</button>
    <a href="{{ route('admin.menus.index') }}">إلغاء</a>
</form>
@endsection
