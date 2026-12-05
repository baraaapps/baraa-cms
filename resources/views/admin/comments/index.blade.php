@extends('layouts.admin')

@section('title', 'التعليقات')

@section('content')
<div class="page-head">
    <h1>التعليقات</h1>
    <p>قائمة التعليقات الواردة من الزوار — اعتمد أو ارفض التعليقات قبل ظهورها للعامة.</p>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($comments->isEmpty())
    <div class="empty-state">
        <p>لا توجد تعليقات بعد.</p>
    </div>
@else
    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>الكاتب</th>
                    <th>البريد الإلكتروني</th>
                    <th>التعليق</th>
                    <th>المحتوى</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($comments as $comment)
                    <tr>
                        <td>{{ $comment->author_name }}</td>
                        <td dir="ltr">{{ $comment->author_email }}</td>
                        <td>{{ $comment->body }}</td>
                        <td>
                            @if(class_exists(\App\Models\Content::class) && $comment->content)
                                {{ $comment->content->title }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-{{ $comment->status }}">{{ $comment->statusLabel() }}</span>
                        </td>
                        <td>{{ $comment->created_at->format('Y-m-d') }}</td>
                        <td class="actions">
                            @if($comment->status !== 'approved')
                                <form method="POST" action="{{ route('admin.comments.approve', $comment) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">اعتماد</button>
                                </form>
                            @endif
                            @if($comment->status !== 'rejected')
                                <form method="POST" action="{{ route('admin.comments.reject', $comment) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-danger">رفض</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $comments->links() }}
    </div>
@endif
@endsection
