@extends('layouts.site')
@section('title', 'Track Your Order')
@section('body_class', 'page-track')

@php
    $flow = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Packed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $keys = array_keys($flow);
@endphp

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Track order</span></nav>
        <h1>Track your order</h1>
        <p>Enter your order number and the mobile number you used at checkout.</p>
    </div>
</section>

<section class="section">
    <div class="wrap" style="max-width:860px">
        <form method="GET" action="{{ route('track') }}" class="form-grid" style="align-items:end">
            <div class="field">
                <label for="order">Order number</label>
                <input class="input" id="order" name="order" value="{{ request('order') }}" placeholder="SB2610071234" required>
            </div>
            <div class="field">
                <label for="phone">Mobile number</label>
                <input class="input" id="phone" name="phone" value="{{ request('phone') }}" placeholder="01XXXXXXXXX" required>
            </div>
            <div class="full"><button class="btn btn-block">Track order {!! icon('search', 'icon') !!}</button></div>
        </form>

        @if ($searched && ! $order)
            <div class="alert alert-err" style="margin-top:28px">We could not find an order with those details. Please check and try again, or <a href="{{ route('contact') }}"><u>contact us</u></a>.</div>
        @endif

        @if ($order)
            <div style="margin-top:48px">
                <div class="section-head" style="margin-bottom:8px">
                    <div>
                        <span class="eyebrow">Order {{ $order->order_number }}</span>
                        <h2 class="title-md" style="margin:0">{{ $order->status_label }}</h2>
                    </div>
                    <span class="muted">Placed {{ dhaka_time($order->created_at) }}</span>
                </div>

                @if (in_array($order->status, \App\Models\Order::RELEASED, true))
                    <div class="alert alert-err" style="margin-top:20px">This order was {{ strtolower($order->status_label) }}. Contact us if you have any questions.</div>
                @else
                    @php $at = array_search($order->status, $keys, true); @endphp
                    <div class="track-steps">
                        @foreach ($flow as $key => $label)
                            <div class="s {{ $loop->index <= $at ? 'done' : '' }}"><i>@if ($loop->index <= $at){!! icon('check') !!}@endif</i>{{ $label }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="cart-layout" style="grid-template-columns:1fr 1fr">
                    <div>
                        <h4 class="label" style="margin-bottom:16px">Updates</h4>
                        <ul class="history">
                            @foreach ($order->histories as $h)
                                <li>
                                    <strong>{{ \App\Models\Order::STATUSES[$h->status] ?? $h->status }}</strong>
                                    @if ($h->note)<div>{{ $h->note }}</div>@endif
                                    <div class="t">{{ dhaka_time($h->created_at) }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="order-box" style="margin:0">
                        @foreach ($order->items as $item)
                            <div class="row"><span>{{ $item->qty }} x {{ $item->name }}</span><span>{{ money($item->total) }}</span></div>
                        @endforeach
                        <div class="row"><strong>Total</strong><strong>{{ money($order->total) }}</strong></div>
                        <div class="row"><span class="k">Payment</span><span>{{ $order->payment_label }}, {{ $order->payment_status }}</span></div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
