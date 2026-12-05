@extends('layouts.admin')

@section('title', 'توكنات API')

@section('content')
<div class="page-head">
    <h1>توكنات API</h1>
    <p>توكنات الوصول إلى واجهة برمجة التطبيقات العامة (‎/api/v1). التوكن يُعرض مرة واحدة فقط عند إنشائه — احفظه في مكان آمن.</p>
</div>

@if ($plainToken)
    <div class="card token-once">
        <h2>التوكن الجديد — انسخه الآن</h2>
        <p class="muted">لن يظهر هذا التوكن مرة أخرى. يُخزَّن في قاعدة البيانات مشفّراً (sha256).</p>
        <code class="token-value" dir="ltr">{{ $plainToken }}</code>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <h2>إنشاء توكن جديد</h2>
    <form action="{{ route('admin.api-tokens.store') }}" method="POST" class="inline-form-grid">
        @csrf
        <div class="form-group">
            <label for="name">اسم التوكن</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="مثال: تطبيق الجوال">
        </div>
        @if ($users->isNotEmpty())
            <div class="form-group">
                <label for="user_id">المستخدم (اختياري — افتراضياً حسابك)</label>
                <select id="user_id" name="user_id">
                    <option value="">حسابي</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="form-group form-check">
            <label><input type="checkbox" name="abilities[]" value="content.view_drafts" checked> السماح بعرض المسودات (content.view_drafts)</label>
        </div>
        <button type="submit" class="btn btn-primary">إنشاء التوكن</button>
    </form>
</div>

<div class="card">
    <h2>التوكنات الحالية</h2>
    @if ($tokens->isEmpty())
        <p class="muted">لا توجد توكنات بعد.</p>
    @else
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>المستخدم</th>
                    <th>الصلاحيات</th>
                    <th>آخر استخدام</th>
                    <th>أُنشئ في</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tokens as $token)
                    <tr>
                        <td>{{ $token->name }}</td>
                        <td>{{ $token->user->name ?? '—' }}</td>
                        <td>{{ implode('، ', $token->abilities ?? []) }}</td>
                        <td>{{ $token->last_used_at ? $token->last_used_at->format('Y-m-d') : 'لم يُستخدم' }}</td>
                        <td>{{ $token->created_at->format('Y-m-d') }}</td>
                        <td>
                            <form action="{{ route('admin.api-tokens.destroy', $token) }}" method="POST" onsubmit="return confirm('حذف هذا التوكن؟ سيتوقف عمل أي تطبيق يستخدمه.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
