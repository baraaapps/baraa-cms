@extends('layouts.admin')

@section('title', 'الإعدادات')

@section('content')
<div class="page-head">
    <h1>إعدادات الموقع</h1>
    <p>البيانات العامة للموقع وخيارات القراءة والصفحة الرئيسية.</p>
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
    <form method="POST" action="{{ route('admin.settings.save') }}" class="form">
        @csrf

        <div class="form-group">
            <label for="site_name">اسم الموقع</label>
            <input type="text" id="site_name" name="site_name" value="{{ old('site_name', $settings['site.name']) }}" required maxlength="255" class="form-control">
        </div>

        <div class="form-group">
            <label for="site_description">وصف الموقع</label>
            <textarea id="site_description" name="site_description" maxlength="1000" rows="3" class="form-control">{{ old('site_description', $settings['site.description']) }}</textarea>
        </div>

        <div class="form-group">
            <label for="site_language">لغة الموقع</label>
            <select id="site_language" name="site_language" class="form-control">
                <option value="ar" @selected(old('site_language', $settings['site.language']) === 'ar')>العربية</option>
                <option value="en" @selected(old('site_language', $settings['site.language']) === 'en')>الإنجليزية</option>
            </select>
        </div>

        <div class="form-group">
            <label for="site_posts_per_page">عدد المقالات في الصفحة</label>
            <input type="number" id="site_posts_per_page" name="site_posts_per_page" value="{{ old('site_posts_per_page', $settings['site.posts_per_page']) }}" required min="1" max="50" class="form-control">
        </div>

        <div class="form-group">
            <label for="reading_homepage_type">نوع الصفحة الرئيسية</label>
            <select id="reading_homepage_type" name="reading_homepage_type" class="form-control">
                <option value="page" @selected(old('reading_homepage_type', $settings['reading.homepage_type']) === 'page')>صفحة ثابتة</option>
                <option value="posts" @selected(old('reading_homepage_type', $settings['reading.homepage_type']) === 'posts')>أحدث المقالات</option>
            </select>
        </div>

        <div class="form-group">
            <label for="reading_homepage_id">معرّف صفحة الرئيسية (اختياري)</label>
            <input type="number" id="reading_homepage_id" name="reading_homepage_id" value="{{ old('reading_homepage_id', $settings['reading.homepage_id']) }}" min="1" class="form-control">
            <small class="form-hint">اتركه فارغًا لاستخدام الصفحة الافتراضية.</small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
        </div>
    </form>
</div>
@endsection
