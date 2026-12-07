<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Enforces Role-Based Access Control (RBAC) per route.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (!$user || !$user->hasRole(...$roles)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'غير مصرح لك بتنفيذ هذا الإجراء.',
                ], 403);
            }

            abort(403, 'غير مصرح لك بالوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
