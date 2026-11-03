@extends('layouts.site')
@section('title', 'Thank you for your order')
@section('body_class', 'page-complete')

@section('content')
<section class="section">
    <div class="wrap">
        <div class="done-card">
            <span class="done-icon">{!! icon('check') !!}</span>
            <span class="eyebrow">Order received</span>
            <h1 class="title-lg">Thank you, {{ \Illuminate\Support\Str::of($order->customer_name)->explode(' ')->first() }}</h1>
            <p class="muted">Your order <strong style="color:var(--text)">{{ $order->order_number }}</strong> has been placed. Our team will call {{ $order->phone }} to confirm it before dispatch.</p>

            <div class="order-box">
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
                <div class="row"><span class="k">Payment</span><span>{{ $order->payment_label }}{{ $order->transaction_id ? ' (TrxID '.$order->transaction_id.')' : '' }}</span></div>
                <div class="row"><span class="k">Deliver to</span><span>{{ $order->address }}</span></div>
            </div>

            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:34px">
                <a href="{{ route('track', ['order' => $order->order_number, 'phone' => $order->phone]) }}" class="btn btn-outline">Track this order</a>
                <a href="{{ route('shop') }}" class="btn">Continue shopping {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        </div>
    </div>
</section>
@endsection
