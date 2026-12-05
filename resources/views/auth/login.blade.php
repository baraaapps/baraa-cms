@extends('layouts.auth')

@section('title', 'تسجيل الدخول')

@section('content')
<h1 class="auth-title">تسجيل الدخول</h1>
<p class="auth-subtitle">أهلاً بعودتك إلى لوحة تحكم براعة</p>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('login.attempt') }}" method="POST" class="auth-form">
    @csrf
    <div class="form-group">
        <label for="email">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr">
    </div>
    <div class="form-group">
        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" required>
    </div>
    <div class="form-group form-check">
        <label><input type="checkbox" name="remember" value="1"> تذكرني</label>
    </div>
    <button type="submit" class="btn btn-primary btn-block">دخول</button>
</form>

<p class="auth-switch">ليس لديك حساب؟ <a href="{{ route('register') }}">أنشئ حساباً جديداً</a></p>
@endsection
