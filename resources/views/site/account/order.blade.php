@extends('layouts.site')
@section('title', 'Order '.$order->order_number)
@section('body_class', 'page-account')

@php
    $flow = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Packed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $at = array_search($order->status, array_keys($flow), true);
@endphp

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('account') }}">My account</a><span>/</span><span>{{ $order->order_number }}</span></nav>
        <h1>Order {{ $order->order_number }}</h1>
        <p>Placed {{ dhaka_time($order->created_at) }}</p>
    </div>
</section>

<section class="section">
    <div class="wrap" style="max-width:980px">
        @if (in_array($order->status, \App\Models\Order::RELEASED, true))
            <div class="alert alert-err">This order was {{ strtolower($order->status_label) }}.</div>
        @else
            <div class="track-steps">
                @foreach ($flow as $key => $label)
                    <div class="s {{ $at !== false && $loop->index <= $at ? 'done' : '' }}"><i>@if ($at !== false && $loop->index <= $at){!! icon('check') !!}@endif</i>{{ $label }}</div>
                @endforeach
            </div>
        @endif

        <div class="cart-layout" style="grid-template-columns:1.3fr 1fr">
            <div class="order-box" style="margin:0">
                @foreach ($order->items as $item)
                    <div class="row">
                        <span>{{ $item->qty }} x {{ $item->name }} <span class="muted">{{ collect([$item->variant, $item->color])->filter()->implode(' / ') }}</span></span>
                        <span>{{ money($item->total) }}</span>
                    </div>
                @endforeach
                <div class="row"><span class="k">Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
                @if ($order->bulk_discount > 0)<div class="row"><span class="k">Buy more, save more</span><span>- {{ money($order->bulk_discount) }}</span></div>@endif
                @if ($order->discount > 0)<div class="row"><span class="k">Discount</span><span>- {{ money($order->discount) }}</span></div>@endif
                <div class="row"><span class="k">Delivery</span><span>{{ $order->shipping > 0 ? money($order->shipping) : 'Free' }}</span></div>
                <div class="row"><strong>Total</strong><strong>{{ money($order->total) }}</strong></div>
                <div class="row"><span class="k">Payment</span><span>{{ $order->payment_label }}, {{ $order->payment_status }}</span></div>
                <div class="row"><span class="k">Deliver to</span><span>{{ $order->address }}</span></div>
            </div>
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
                @if ($order->status === 'delivered')
                    <a href="{{ route('returns', ['order' => $order->order_number]) }}" class="btn btn-outline btn-sm" style="margin-top:10px">Request a return or exchange</a>
                @endif
            </div>
        </div>
        <a href="{{ route('account') }}" class="link-arrow" style="margin-top:30px">{!! icon('arrow-left') !!} All orders</a>
    </div>
</section>
@endsection
