@extends('layouts.site')
@section('title', 'Frequently Asked Questions')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>FAQ</span></nav>
        <h1>Questions, answered</h1>
        <p>Delivery, payment, returns and more.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="faq-list">
            @foreach ($faqs as $faq)
                <details class="acc" @if ($loop->first) open @endif>
                    <summary>{{ $faq->question }} {!! icon('chevron-down') !!}</summary>
                    <div class="acc-body">{!! nl2br(e($faq->answer)) !!}</div>
                </details>
            @endforeach
        </div>
        <p class="muted" style="text-align:center;margin-top:40px">Still need help? <a href="{{ route('contact') }}"><u>Contact our team</u></a>.</p>
    </div>
</section>
@endsection
