<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge([
            'email' => trim((string) $request->input('email')),
        ]);

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $remember = $request->boolean('remember');

        // Case-insensitive & whitespace-safe lookup (fixes mobile keyboard auto-capitalization / trailing spaces)
        $user = \App\Models\User::whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower($credentials['email'])])->first();

        $passwordMatches = $user && (
            \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)
            || \Illuminate\Support\Facades\Hash::check(trim($credentials['password']), $user->password)
        );

        if ($passwordMatches) {
            if ($user->is_active === false) {
                return back()->withErrors([
                    'email' => 'هذا الحساب معطّل حالياً، يرجى التواصل مع المدير العام لتفعيله.',
                ])->onlyInput('email');
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))->with('success', "مرحباً بك، {$user->name} في نظام وكالة بريق.");
        }

        return back()->withErrors([
            'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'تم تسجيل الخروج بنجاح.');
    }
}
