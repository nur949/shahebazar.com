@extends('site.account.auth')
@section('title', 'Choose a new password')

@section('form')
    <h1 class="auth-title">Choose a new password</h1>
    <p class="auth-sub">Make it at least 8 characters with letters and numbers.</p>

    <form method="POST" action="{{ route('account.reset.submit') }}" class="auth-form" x-data="ajaxSubmitGuard" x-on:submit="lock">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="float-field">
            <input class="input @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email', $email) }}" placeholder=" " required>
            <label for="email">Email address</label>
            {!! icon('mail', 'icon ff-icon') !!}
        </div>
        @error('email')<div class="error ff-error">{{ $message }}</div>@enderror
        <div class="float-field" x-data="pwField">
            <input class="input @error('password') is-invalid @enderror" id="password" x-bind:type="inputType" type="password" name="password" placeholder=" " required autocomplete="new-password" x-on:input="measure">
            <label for="password">New password</label>
            {!! icon('lock', 'icon ff-icon') !!}
            <button type="button" class="pw-eye" x-on:click="toggle" x-bind:aria-label="eyeLabel" x-bind:class="eyeClass">{!! icon('eye', 'icon i-show') !!}{!! icon('x', 'icon i-hide') !!}</button>
            <div class="pw-meter" x-bind:class="strengthClass"><i></i><i></i><i></i><i></i><span x-text="strengthLabel">8+ characters, letters and numbers</span></div>
        </div>
        @error('password')<div class="error ff-error">{{ $message }}</div>@enderror
        <div class="float-field" x-data="pwField">
            <input class="input" id="password_confirmation" x-bind:type="inputType" type="password" name="password_confirmation" placeholder=" " required autocomplete="new-password">
            <label for="password_confirmation">Confirm new password</label>
            {!! icon('check-circle', 'icon ff-icon') !!}
            <button type="button" class="pw-eye" x-on:click="toggle" x-bind:aria-label="eyeLabel" x-bind:class="eyeClass">{!! icon('eye', 'icon i-show') !!}{!! icon('x', 'icon i-hide') !!}</button>
        </div>
        <button class="btn btn-block btn-glow" x-bind:class="btnClass">Update password</button>
    </form>
@endsection
