@extends('layouts.auth')

@section('title', 'إنشاء حساب')

@section('content')
<h1 class="auth-title">إنشاء حساب</h1>
<p class="auth-subtitle">حساب جديد بصلاحية كاتب — يمكنك إنشاء المحتوى وإرساله للمراجعة</p>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('register.store') }}" method="POST" class="auth-form">
    @csrf
    <div class="form-group">
        <label for="name">الاسم</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
    </div>
    <div class="form-group">
        <label for="email">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required dir="ltr">
    </div>
    <div class="form-group">
        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" required>
    </div>
    <div class="form-group">
        <label for="password_confirmation">تأكيد كلمة المرور</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">إنشاء الحساب</button>
</form>

<p class="auth-switch">لديك حساب بالفعل؟ <a href="{{ route('login') }}">سجّل الدخول</a></p>
@endsection
