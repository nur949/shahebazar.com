@extends('layouts.site')
@section('title', 'Contact Us')
@section('body_class', 'page-contact')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Contact</span></nav>
        <h1>{{ $page->title ?? 'Contact' }}</h1>
        <p>{{ $page->subtitle ?? 'We are here to help.' }} Questions about an order, a product or bulk buying? Send us a message.</p>
    </div>
</section>

<section class="section">
    <div class="wrap contact-grid">
        <div>
            <span class="eyebrow">Get in touch</span>
            <h2 class="title-md">Talk to the Shahe Bazar team</h2>
            @if ($page?->content)<div class="prose" style="margin:0;font-size:16px">{!! $page->content !!}</div>@endif
            <div class="contact-list">
                @if ($v = setting('phone'))<div>{!! icon('phone') !!}<div><strong>Phone</strong><a href="tel:{{ preg_replace('/[^\d+]/', '', $v) }}">{{ $v }}</a></div></div>@endif
                @if ($v = setting('whatsapp'))<div>{!! icon('whatsapp') !!}<div><strong>WhatsApp</strong><a href="https://wa.me/{{ preg_replace('/\D/', '', $v) }}" target="_blank" rel="noopener">Chat with us</a></div></div>@endif
                @if ($v = setting('email'))<div>{!! icon('mail') !!}<div><strong>Email</strong><a href="mailto:{{ $v }}">{{ $v }}</a></div></div>@endif
                @if ($v = setting('address'))<div>{!! icon('map-pin') !!}<div><strong>Address</strong>{{ $v }}</div></div>@endif
                @if ($v = setting('business_hours'))<div>{!! icon('clock') !!}<div><strong>Hours</strong>{{ $v }}</div></div>@endif
            </div>
        </div>
        <div>
            @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
            <form method="POST" action="{{ route('contact.submit') }}" class="form-grid" x-data="ajaxForm" x-on:submit.prevent="submit">
                @csrf
                <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="field full">
                    <label for="name">Name *</label>
                    <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>
                    <div class="error" data-error-for="name">@error('name'){{ $message }}@enderror</div>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email') }}">
                    <div class="error" data-error-for="email">@error('email'){{ $message }}@enderror</div>
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}">
                    <div class="error" data-error-for="phone">@error('phone'){{ $message }}@enderror</div>
                </div>
                <div class="field full">
                    <label for="subject">Subject</label>
                    <input class="input" id="subject" name="subject" value="{{ old('subject') }}">
                </div>
                <div class="field full">
                    <label for="message">Message *</label>
                    <textarea class="textarea @error('message') is-invalid @enderror" id="message" name="message" rows="6" required>{{ old('message') }}</textarea>
                    <div class="error" data-error-for="message">@error('message'){{ $message }}@enderror</div>
                </div>
                <div class="full"><p class="form-ok" x-show="hasMessage" x-text="message" style="display:none"></p><button class="btn" x-bind:class="btnClass">Send message {!! icon('send', 'icon icon-end') !!}</button></div>
            </form>
        </div>
    </div>
    @if ($map = setting('map_embed'))
        @if (preg_match('#^https://(www\.)?google\.com/maps/embed#', $map))
            <div class="wrap"><div class="map"><iframe src="{{ $map }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe></div></div>
        @endif
    @endif
</section>
@endsection
