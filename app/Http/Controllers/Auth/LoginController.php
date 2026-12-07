<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request, AuditService $audit)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'بيانات الدخول غير صحيحة.']);
        }

        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'هذا الحساب معطل، يرجى التواصل مع مدير النظام.']);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        $audit->log('user.login', 'User', $user->id, null, ['role' => $user->role], $user, $request);

        return redirect()->intended(route($user->homeRouteName()));
    }

    public function logout(Request $request, AuditService $audit)
    {
        $user = $request->user();
        if ($user) {
            $audit->log('user.logout', 'User', $user->id, null, null, $user, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
