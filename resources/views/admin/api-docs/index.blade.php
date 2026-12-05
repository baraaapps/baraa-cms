@extends('layouts.admin')

@section('title', 'توثيق API')

@section('content')
<div class="page-head">
    <h1>توثيق API</h1>
    <p>واجهة برمجة التطبيقات العامة لنظام براعة — الإصدار الأول (v1). كل الطلبات تعيد JSON. القوائم تعيد الشكل <code dir="ltr">{data: [...], meta: {total, per_page, current_page}}</code>.</p>
</div>

<div class="card">
    <h2>قواعد عامة</h2>
    <ul>
        <li>النهايات العامة تعيد <strong>المحتوى المنشور فقط</strong>.</li>
        <li>لعرض المسودات وقيد المراجعة والمجدولة: أرسل ترويسة <code dir="ltr">Authorization: Bearer &lt;token&gt;</code> مع <code dir="ltr">?include_drafts=1</code>، والتوكن يجب أن يعود لمستخدم يستطيع عرض المسودات (مدير أو محرر، أو صلاحية <code dir="ltr">content.view_drafts</code>).</li>
        <li>التوكن غير الصالح يُتجاهل — يُعاد المحتوى المنشور فقط، ولا يعيد الخادم خطأ 401 على النهايات العامة.</li>
        <li>الترقيم: <code dir="ltr">?per_page=15</code> افتراضياً، والحد الأقصى 100.</li>
        <li>التوكنات تُدار من صفحة <a href="{{ route('admin.api-tokens.index') }}">توكنات API</a> — التوكن يبدأ بـ <code dir="ltr">cms_</code> ويُعرض مرة واحدة فقط.</li>
    </ul>
</div>

@foreach ($endpoints as $endpoint)
    <div class="card endpoint-card">
        <h2><span class="method method-get">{{ $endpoint['method'] }}</span> <code dir="ltr">{{ $endpoint['path'] }}</code></h2>
        <p><strong>{{ $endpoint['title'] }}</strong> — {{ $endpoint['description'] }}</p>
        <h3>مثال curl</h3>
        <pre dir="ltr">{{ $endpoint['curl'] }}</pre>
        <h3>مثال على الرد</h3>
        <pre dir="ltr">{{ $endpoint['response'] }}</pre>
    </div>
@endforeach
@endsection
