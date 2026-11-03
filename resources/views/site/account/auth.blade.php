{{-- Shared frame for sign in, sign up and password pages: full-bleed photo with a glass card. --}}
@extends('layouts.site')
@section('body_class', 'page-auth')

@php $authBg = media(setting('auth_image')) ?: media(setting('home_quality_image')) ?: media(setting('home_story_image')); @endphp

@section('content')
<section class="auth-stage">
    @if ($authBg)<img class="auth-bg" src="{{ $authBg }}" alt="" fetchpriority="high">@endif
    <div class="auth-shade"></div>

    <div class="wrap auth-grid">
        <div class="auth-copy on-dark">
            <span class="eyebrow">{{ setting('site_name', 'Shahe Bazar') }} members</span>
            <h2>Shop faster.<br>Track every order.<br><em class="script">Reorder in one tap.</em></h2>
            <ul>
                <li>{!! icon('receipt') !!} Every order and its status in one place</li>
                <li>{!! icon('zap') !!} Checkout in seconds with saved details</li>
                <li>{!! icon('sparkle') !!} Member-only offers and early deals</li>
            </ul>
        </div>

        <div class="glass-card">
            @yield('form')
        </div>
    </div>
</section>
@endsection
