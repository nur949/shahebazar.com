<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        if ($user && $user->canAccessAdmin()) {
            return redirect()->to($user->canSection('dashboard') ? route('admin.dashboard') : $user->defaultAdminUrl());
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:200',
        ]);

        // Throttle per IP and per account, so attackers cannot rotate either one.
        $ipKey = 'admin-login-ip|'.$request->ip();
        $userKey = 'admin-login-user|'.Str::lower($data['email']);
        foreach ([$ipKey => 8, $userKey => 5] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                Log::warning('Admin login locked out', ['ip' => $request->ip(), 'email' => $data['email']]);
                throw ValidationException::withMessages([
                    'email' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.',
                ]);
            }
        }

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::hit($ipKey, 900);
            RateLimiter::hit($userKey, 900);
            Log::notice('Admin login failed', ['ip' => $request->ip(), 'email' => $data['email']]);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        if (! Auth::user()->canAccessAdmin()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'This account has no admin access.']);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($userKey);
        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->save();
        Log::info('Admin login', ['user' => Auth::id(), 'ip' => $request->ip()]);

        $user = Auth::user();
        return redirect()->intended($user->canSection('dashboard') ? route('admin.dashboard') : $user->defaultAdminUrl());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
