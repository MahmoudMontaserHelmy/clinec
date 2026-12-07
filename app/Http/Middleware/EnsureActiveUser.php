<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Ensures deactivated staff accounts cannot continue using active sessions.
 */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'تم إيقاف هذا الحساب.'], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'تم تعطيل حسابك، يرجى مراجعة مدير النظام.',
            ]);
        }

        return $next($request);
    }
}
