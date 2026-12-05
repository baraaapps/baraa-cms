<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $query = ApiToken::with('user')->orderByDesc('id');

        if ($user && (! isset($user->role) || $user->role !== 'admin')) {
            $query->where('user_id', $user->id);
        }

        return view('admin.api-tokens.index', [
            'tokens' => $query->get(),
            'plainToken' => session('plain_token'),
            'users' => $this->tokenUsers(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'abilities' => ['nullable', 'array'],
            'abilities.*' => ['string'],
        ]);

        $owner = Auth::user();

        // Only admins may create a token for another user.
        if (! empty($validated['user_id']) && isset($owner->role) && $owner->role === 'admin') {
            $owner = \App\Models\User::findOrFail($validated['user_id']);
        }

        $abilities = $validated['abilities'] ?? ['content.view_drafts'];

        [$token, $plain] = ApiToken::createToken($owner, $validated['name'], $abilities);

        // The plain token is shown ONCE, via a flashed session value.
        return redirect()->route('admin.api-tokens.index')
            ->with('plain_token', $plain)
            ->with('status', 'تم إنشاء التوكن «' . $token->name . '». انسخه الآن — لن يظهر مرة أخرى.');
    }

    public function destroy(Request $request, ApiToken $token): RedirectResponse
    {
        $user = Auth::user();

        if ($user && $token->user_id !== $user->id && (! isset($user->role) || $user->role !== 'admin')) {
            abort(403, 'لا تملك صلاحية حذف هذا التوكن.');
        }

        $token->delete();

        return redirect()->route('admin.api-tokens.index')->with('status', 'تم حذف التوكن.');
    }

    /** Users list for the admin "create for user" select (admins only). */
    protected function tokenUsers()
    {
        $user = Auth::user();

        if ($user && isset($user->role) && $user->role === 'admin') {
            return \App\Models\User::orderBy('name')->get(['id', 'name', 'email']);
        }

        return collect();
    }
}
