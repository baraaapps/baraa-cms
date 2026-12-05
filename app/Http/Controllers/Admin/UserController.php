<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Change a user's role. Admin only (enforced by the route middleware),
     * and an admin may not demote themselves.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'editor', 'author'])],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== 'admin') {
            return back()->with('error', 'لا يمكنك تغيير دور حسابك الخاص.');
        }

        $user->update(['role' => $validated['role']]);

        return back()->with('success', 'تم تحديث دور المستخدم «'.$user->name.'» إلى '.match ($validated['role']) {
            'admin' => 'مدير',
            'editor' => 'محرر',
            default => 'كاتب',
        }.'.');
    }
}
