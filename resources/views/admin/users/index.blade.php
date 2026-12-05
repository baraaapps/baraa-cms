@extends('layouts.admin')

@section('title', 'المستخدمون')

@section('content')
<div class="page-head">
    <h1>المستخدمون</h1>
    <p>إدارة حسابات فريق العمل وأدوارهم: مدير، محرر، كاتب.</p>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>الاسم</th>
                <th>البريد الإلكتروني</th>
                <th>الدور الحالي</th>
                <th>تغيير الدور</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td dir="ltr">{{ $user->email }}</td>
                    <td>
                        <span class="badge badge-{{ $user->role }}">
                            {{ $user->role === 'admin' ? 'مدير' : ($user->role === 'editor' ? 'محرر' : 'كاتب') }}
                        </span>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="inline-form">
                            @csrf
                            <select name="role" class="form-select">
                                <option value="admin" @selected($user->role === 'admin')>مدير</option>
                                <option value="editor" @selected($user->role === 'editor')>محرر</option>
                                <option value="author" @selected($user->role === 'author')>كاتب</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">حفظ</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="pagination">
    {{ $users->links() }}
</div>
@endsection
