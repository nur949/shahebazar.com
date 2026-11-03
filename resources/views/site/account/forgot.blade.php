@extends('site.account.auth')
@section('title', 'Forgot password')

@section('form')
    <h1 class="auth-title">Reset your password</h1>
    <p class="auth-sub">Enter the email on your account and we will send a reset link. No email on your account? <a href="{{ route('contact') }}" class="link-strong">Contact us</a>.</p>

    <form method="POST" action="{{ route('account.forgot.submit') }}" class="auth-form" x-data="ajaxSubmitGuard" x-on:submit="lock">
        @csrf
        <div class="float-field">
            <input class="input @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email') }}" placeholder=" " required autofocus>
            <label for="email">Email address</label>
            {!! icon('mail', 'icon ff-icon') !!}
        </div>
        @error('email')<div class="error ff-error">{{ $message }}</div>@enderror
        <button class="btn btn-block btn-glow" x-bind:class="btnClass">Send reset link {!! icon('send', 'icon icon-end') !!}</button>
    </form>

    <p class="auth-switch"><a href="{{ route('account.login') }}" class="link-strong">Back to sign in</a></p>
@endsection
