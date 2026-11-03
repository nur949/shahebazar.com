{{-- Sign in and sign up in one card. Alpine switches tabs without a page load. --}}
@extends('site.account.auth')
@section('title', $mode === 'register' ? 'Create account' : 'Sign in')

@section('form')
<div x-data="authPortal" data-mode="{{ $mode }}" data-login-url="{{ route('account.login') }}" data-register-url="{{ route('account.register') }}">
    <div class="auth-tabs" role="tablist" x-bind:class="tabsClass">
        <button type="button" role="tab" data-mode="login" x-on:click="pick">Sign in</button>
        <button type="button" role="tab" data-mode="register" x-on:click="pick">Create account</button>
        <span class="auth-tab-ink"></span>
    </div>

    {{-- Sign in --}}
    <div class="auth-pane" x-show="isLogin" @if ($mode !== 'login') style="display:none" @endif>
        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-sub">Sign in with your mobile number or email.</p>
        <form method="POST" action="{{ route('account.login.submit') }}" class="auth-form" x-data="ajaxSubmitGuard" x-on:submit="lock">
            @csrf
            <div class="float-field">
                <input class="input @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login') }}" placeholder=" " required autocomplete="username">
                <label for="login">Mobile number or email</label>
                {!! icon('user', 'icon ff-icon') !!}
            </div>
            @error('login')<div class="error ff-error">{{ $message }}</div>@enderror
            <div class="float-field" x-data="pwField">
                <input class="input" id="password" x-bind:type="inputType" type="password" name="password" placeholder=" " required autocomplete="current-password">
                <label for="password">Password</label>
                {!! icon('lock', 'icon ff-icon') !!}
                <button type="button" class="pw-eye" x-on:click="toggle" x-bind:aria-label="eyeLabel" x-bind:class="eyeClass">{!! icon('eye', 'icon i-show') !!}{!! icon('x', 'icon i-hide') !!}</button>
            </div>
            <div class="auth-row">
                <label class="check"><input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
                <a href="{{ route('account.forgot') }}" class="link-btn">Forgot password?</a>
            </div>
            <button class="btn btn-block btn-glow" x-bind:class="btnClass">Sign in {!! icon('arrow-right', 'icon icon-end') !!}</button>
        </form>
        <p class="auth-switch">New here? <button type="button" class="link-strong" data-mode="register" x-on:click="pick">Create an account</button></p>
    </div>

    {{-- Sign up --}}
    <div class="auth-pane" x-show="isRegister" @if ($mode !== 'register') style="display:none" @endif>
        <h1 class="auth-title">Join {{ setting('site_name', 'Shahe Bazar') }}</h1>
        <p class="auth-sub">It takes less than a minute.</p>
        <form method="POST" action="{{ route('account.register.submit') }}" class="auth-form" x-data="ajaxSubmitGuard" x-on:submit="lock">
            @csrf
            <div class="float-field">
                <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder=" " required autocomplete="name">
                <label for="name">Full name</label>
                {!! icon('user', 'icon ff-icon') !!}
            </div>
            @error('name')<div class="error ff-error">{{ $message }}</div>@enderror
            <div class="float-field">
                <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" placeholder=" " required autocomplete="tel">
                <label for="phone">Mobile number (01XXXXXXXXX)</label>
                {!! icon('phone', 'icon ff-icon') !!}
            </div>
            @error('phone')<div class="error ff-error">{{ $message }}</div>@enderror
            <div class="float-field">
                <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" placeholder=" " autocomplete="email">
                <label for="email">Email (optional)</label>
                {!! icon('mail', 'icon ff-icon') !!}
            </div>
            @error('email')<div class="error ff-error">{{ $message }}</div>@enderror
            <div class="float-field" x-data="pwField">
                <input class="input @error('password') is-invalid @enderror" id="new_password" x-bind:type="inputType" type="password" name="password" placeholder=" " required autocomplete="new-password" x-on:input="measure">
                <label for="new_password">Create password</label>
                {!! icon('lock', 'icon ff-icon') !!}
                <button type="button" class="pw-eye" x-on:click="toggle" x-bind:aria-label="eyeLabel" x-bind:class="eyeClass">{!! icon('eye', 'icon i-show') !!}{!! icon('x', 'icon i-hide') !!}</button>
                <div class="pw-meter" x-bind:class="strengthClass"><i></i><i></i><i></i><i></i><span x-text="strengthLabel">8+ characters, letters and numbers</span></div>
            </div>
            @error('password')<div class="error ff-error">{{ $message }}</div>@enderror
            <div class="float-field" x-data="pwField">
                <input class="input" id="password_confirmation" x-bind:type="inputType" type="password" name="password_confirmation" placeholder=" " required autocomplete="new-password">
                <label for="password_confirmation">Confirm password</label>
                {!! icon('check-circle', 'icon ff-icon') !!}
                <button type="button" class="pw-eye" x-on:click="toggle" x-bind:aria-label="eyeLabel" x-bind:class="eyeClass">{!! icon('eye', 'icon i-show') !!}{!! icon('x', 'icon i-hide') !!}</button>
            </div>
            <button class="btn btn-block btn-glow" x-bind:class="btnClass">Create account {!! icon('arrow-right', 'icon icon-end') !!}</button>
            <p class="auth-legal">By joining you agree to our <a href="{{ route('page', 'terms-and-conditions') }}">terms</a> and <a href="{{ route('page', 'privacy-policy') }}">privacy policy</a>.</p>
        </form>
        <p class="auth-switch">Already a member? <button type="button" class="link-strong" data-mode="login" x-on:click="pick">Sign in</button></p>
    </div>
</div>
@endsection
