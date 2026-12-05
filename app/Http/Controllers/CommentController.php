<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Content;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Public comment submission. New comments are always created as
     * pending and only appear on the post page after an editor/admin
     * approves them. Rate-limited on the route (max 5/minute per IP).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'content_id' => ['required', 'integer', 'exists:contents,id'],
            'author_name' => ['required', 'string', 'max:100'],
            'author_email' => ['required', 'email', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        Comment::create([
            'content_id' => $validated['content_id'],
            'author_name' => $validated['author_name'],
            'author_email' => $validated['author_email'],
            'body' => $validated['body'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'تم استلام تعليقك، وسيظهر بعد اعتماده من فريق التحرير.');
    }
}
