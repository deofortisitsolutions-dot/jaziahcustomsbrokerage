<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = $request->user();

            if (! $user->is_active) {
                ActivityLog::record($user, 'login_denied', null, ['reason' => 'inactive_account'], $user->id);
                Auth::logout();

                return back()->withErrors(['email' => 'This account is inactive.']);
            }

            ActivityLog::record($user, 'login', null, ['remember' => $request->boolean('remember')], $user->id);

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if ($user = $request->user()) {
            ActivityLog::record($user, 'logout', null, null, $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
