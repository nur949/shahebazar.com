<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/** Customer sign in, sign up, password reset and the "My account" area. */
class AccountController extends Controller
{
    protected function guard()
    {
        return Auth::guard('customer');
    }

    public function showLogin(Request $request)
    {
        // "Sign in" links from the checkout come back to the checkout afterwards.
        if ($request->get('next') === 'checkout') {
            session(['url.intended' => route('checkout')]);
        }
        return view('site.account.portal', ['mode' => 'login']);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string|max:160',
            'password' => 'required|string|max:200',
        ], [], ['login' => 'mobile number or email']);

        $key = 'customer-login|'.Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['login' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.']);
        }

        // Sign in with a mobile number or an email address.
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $value = $field === 'phone' ? (bd_phone($data['login']) ?? $data['login']) : Str::lower($data['login']);

        if (! $this->guard()->attempt([$field => $value, 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['login' => 'The mobile number, email or password is not correct.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $this->guard()->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('account'))->with('success', 'Welcome back, '.Str::of($this->guard()->user()->name)->explode(' ')->first().'.');
    }

    public function showRegister()
    {
        return view('site.account.portal', ['mode' => 'register']);
    }

    public function register(Request $request)
    {
        $request->merge(['phone' => bd_phone($request->input('phone')) ?? $request->input('phone'), 'email' => $request->filled('email') ? Str::lower(trim($request->input('email'))) : null]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('customers', 'phone')],
            'email' => ['nullable', 'email', 'max:160', Rule::unique('customers', 'email')],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number, for example 01712345678.',
            'phone.unique' => 'An account with this mobile number already exists. Please sign in.',
            'email.unique' => 'An account with this email already exists. Please sign in.',
        ]);

        $customer = Customer::create([
            'name' => clean_dashes($data['name']),
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
        ]);

        $this->guard()->login($customer, true);
        $request->session()->regenerate();

        return redirect()->intended(route('account'))->with('success', 'Your account is ready. Welcome to '.setting('site_name', 'Shahe Bazar').'.');
    }

    public function logout(Request $request)
    {
        $this->guard()->logout();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'You have signed out.');
    }

    public function dashboard()
    {
        $customer = $this->guard()->user();
        return view('site.account.dashboard', [
            'customer' => $customer,
            'orders' => $customer->orders()->withCount('items')->paginate(10),
        ]);
    }

    public function order(string $number)
    {
        $order = $this->guard()->user()->orders()->where('order_number', $number)->with(['items', 'histories'])->firstOrFail();
        return view('site.account.order', compact('order'));
    }

    public function updateProfile(Request $request)
    {
        $customer = $this->guard()->user();
        $request->merge(['email' => $request->filled('email') ? Str::lower(trim($request->input('email'))) : null]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['nullable', 'email', 'max:160', Rule::unique('customers', 'email')->ignore($customer->id)],
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:80',
            'area' => 'nullable|in:inside,outside',
        ]);
        $customer->fill([
            'name' => clean_dashes($data['name']),
            'email' => $data['email'],
            'address' => isset($data['address']) ? clean_dashes($data['address']) : null,
            'city' => $data['city'] ?? null,
            'area' => $data['area'] ?? null,
        ])->save();
        return back()->with('success', 'Profile saved.');
    }

    public function updatePassword(Request $request)
    {
        $customer = $this->guard()->user();
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        if (! Hash::check($data['current_password'], $customer->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is not correct.']);
        }
        $customer->forceFill(['password' => $data['password']])->save();
        return back()->with('success', 'Password changed.');
    }

    public function showForgot()
    {
        return view('site.account.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        // Same answer whether or not the email exists, so accounts cannot be discovered.
        Password::broker('customers')->sendResetLink(['email' => Str::lower($request->input('email'))]);
        return back()->with('success', 'If an account uses this email, a reset link is on its way.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('site.account.reset', ['token' => $token, 'email' => $request->get('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Customer $customer, string $password) {
                $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($customer));
            }
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
        return redirect()->route('account.login')->with('success', 'Password updated. Please sign in.');
    }
}
