@extends('layouts.site')
@section('title', 'Return or Exchange Request')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Return or exchange</span></nav>
        <h1>Return or exchange</h1>
        <p>Wrong size or a problem with your order? Tell us within 3 days of delivery and we will sort it out.</p>
    </div>
</section>

<section class="section">
    <div class="wrap contact-grid">
        <div>
            <span class="eyebrow">How it works</span>
            <h2 class="title-md">Three simple steps</h2>
            <ol class="steps-list">
                <li><b>1</b><div><strong>Send the request</strong><span>Use your order number and the mobile number you ordered with.</span></div></li>
                <li><b>2</b><div><strong>We call you</strong><span>Our team confirms the details within one working day.</span></div></li>
                <li><b>3</b><div><strong>Swap or refund</strong><span>We collect the item and deliver the replacement, or arrange your refund.</span></div></li>
            </ol>
            <p class="muted">Items must be unused and in the original packaging. Fresh food is checked on delivery. Read the full <a href="{{ route('page', 'return-policy') }}"><u>return policy</u></a>.</p>
        </div>
        <div>
            <form method="POST" action="{{ route('returns.submit') }}" class="form-grid" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass">
                @csrf
                <div class="field">
                    <label for="order_number">Order number *</label>
                    <input class="input" id="order_number" name="order_number" placeholder="SB2610071234" value="{{ request('order') }}" required>
                    <div class="error" data-error-for="order_number"></div>
                </div>
                <div class="field">
                    <label for="phone">Mobile number *</label>
                    <input class="input" id="phone" name="phone" placeholder="01XXXXXXXXX" required>
                    <div class="error" data-error-for="phone"></div>
                </div>
                <div class="field full">
                    <label for="name">Your name *</label>
                    <input class="input" id="name" name="name" required>
                    <div class="error" data-error-for="name"></div>
                </div>
                <div class="field full">
                    <span class="label">I would like *</span>
                    <div class="seg">
                        <label><input type="radio" name="type" value="exchange" checked> <span>An exchange</span></label>
                        <label><input type="radio" name="type" value="return"> <span>A return</span></label>
                    </div>
                </div>
                <div class="field full">
                    <label for="reason">Reason *</label>
                    <select class="select" id="reason" name="reason" required>
                        @foreach ($reasons as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach
                    </select>
                </div>
                <div class="field full">
                    <label for="details">Details</label>
                    <textarea class="textarea" id="details" name="details" rows="4" placeholder="Which item, and what went wrong"></textarea>
                </div>
                <div class="full">
                    <button class="btn" x-bind:class="btnClass">Send request {!! icon('send', 'icon icon-end') !!}</button>
                    <p class="form-ok" x-show="hasMessage" x-text="message"></p>
                    <p class="error" x-show="hasError" x-text="error"></p>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
