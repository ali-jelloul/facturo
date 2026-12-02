<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restreint une route aux rôles indiqués (ex. role:admin,assistant).
 * Rôle non autorisé → 403 JSON avec un message en français.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Votre rôle ne permet pas cette action.',
            ], 403);
        }

        return $next($request);
    }
}
