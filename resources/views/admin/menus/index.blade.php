@extends('layouts.admin')

@section('title', 'القوائم')

@section('content')
<div class="page-head">
    <h1>القوائم</h1>
    <a class="btn" href="{{ route('admin.menus.create') }}">+ قائمة جديدة</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($menus->isEmpty())
    <div class="empty">لا توجد قوائم بعد.</div>
@else
    <table class="table">
        <thead>
            <tr>
                <th>الاسم</th>
                <th>عدد العناصر</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @foreach($menus as $menu)
                <tr>
                    <td>{{ $menu->name }}</td>
                    <td>{{ count($menu->items ?? []) }}</td>
                    <td>
                        <a href="{{ route('admin.menus.edit', $menu) }}">تعديل</a>
                        <form action="{{ route('admin.menus.destroy', $menu) }}" method="POST" style="display:inline" onsubmit="return confirm('حذف هذه القائمة؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-danger">حذف</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection
