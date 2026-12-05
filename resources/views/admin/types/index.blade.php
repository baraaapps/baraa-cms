@extends('layouts.admin')

@section('title', 'أنواع المحتوى')

@section('content')
<div class="page-head">
    <h1>أنواع المحتوى</h1>
    <p>الأنواع المدمجة (صفحة، مقال) وأنواعك المخصصة مع حقولها الخاصة.</p>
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
                <th>الحقول المخصصة</th>
                <th>عدد العناصر</th>
                <th>مدمج؟</th>
            </tr>
        </thead>
        <tbody>
            @foreach($types as $type)
                <tr>
                    <td>{{ $type->icon }} {{ $type->name }}</td>
                    <td><code dir="ltr">{{ $type->slug }}</code></td>
                    <td>
                        @if($type->fieldDefinitions())
                            {{ collect($type->fieldDefinitions())->pluck('label')->join('، ') }}
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $type->contents_count }}</td>
                    <td>{{ $type->is_builtin ? 'نعم' : 'لا' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if(auth()->user()->isAdmin())
    <div class="card form-card">
        <h2>إنشاء نوع محتوى جديد</h2>
        <form method="POST" action="{{ route('admin.types.store') }}">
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
                <label for="icon">الأيقونة</label>
                <input type="text" name="icon" id="icon" value="{{ old('icon') }}" placeholder="مثال: 🛠️">
            </div>
            <h3>الحقول المخصصة</h3>
            <p class="muted">املأ صفًا لكل حقل إضافي تريد جمعه مع هذا النوع من المحتوى.</p>
            @for($i = 0; $i < 4; $i++)
                <div class="field-row">
                    <input type="text" name="fields[{{ $i }}][key]" placeholder="المفتاح (بالإنجليزية)" value="{{ old("fields.$i.key") }}">
                    <input type="text" name="fields[{{ $i }}][label]" placeholder="التسمية" value="{{ old("fields.$i.label") }}">
                    <select name="fields[{{ $i }}][type]">
                        <option value="text">نص</option>
                        <option value="number">رقم</option>
                        <option value="select">قائمة اختيار</option>
                        <option value="textarea">نص طويل</option>
                    </select>
                    <label class="check"><input type="checkbox" name="fields[{{ $i }}][required]" value="1"> مطلوب</label>
                </div>
            @endfor
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">إنشاء النوع</button>
            </div>
        </form>
    </div>
@endif
@endsection
