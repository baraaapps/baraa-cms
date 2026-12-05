<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ApiTokenAuth
{
    /**
     * Parse `Authorization: Bearer <token>`, look it up by sha256 hash and,
     * when valid, set the token owner as the request user for API routes.
     *
     * Missing/invalid tokens do NOT 401 — the request proceeds as guest and
     * public endpoints still work; controllers decide what drafts are visible.
     */
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken();

        if ($plain && Schema::hasTable('api_tokens')) {
            $token = ApiToken::where('token_hash', hash('sha256', $plain))->first();

            if ($token && $token->user) {
                $token->forceFill(['last_used_at' => now()])->saveQuietly();

                $request->attributes->set('api_token', $token);
                $request->attributes->set('api_token_user', $token->user);
                $request->attributes->set('api_can_view_drafts', $token->canViewDrafts());

                $request->setUserResolver(fn () => $token->user);
            }
        }

        if (! $request->attributes->has('api_can_view_drafts')) {
            $request->attributes->set('api_can_view_drafts', false);
        }

        return $next($request);
    }
}
