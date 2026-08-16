<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active || ! in_array($user->role->value, $roles, true)) {
            if (! $request->is('api/*')) {
                abort(403);
            }

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'You are not authorized to perform this action.',
                'errors' => [],
                'meta' => [],
            ], 403);
        }

        return $next($request);
    }
}
