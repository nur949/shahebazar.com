@extends('layouts.site')
@section('title', 'Your Cart')
@section('body_class', 'page-cart')

@section('content')
<section class="section-sm">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Cart</span></nav>
        <h1 class="title-lg">Your cart</h1>

        @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-err">{{ session('error') }}</div>@endif

        @if ($lines->isEmpty())
            <div class="empty-state big">
                {!! icon('cart') !!}
                <h3>Your cart is empty</h3>
                <p>Browse fresh groceries, gadgets and more.</p>
                <a href="{{ route('shop') }}" class="btn">Start shopping {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        @else
            <div class="cart-layout" x-data="cartPage">
                <div class="cart-lines">
                    @foreach ($lines as $line)
                        <div class="cart-line" data-cart-line="{{ $line->key }}" data-qty="{{ $line->qty }}">
                            <a href="{{ route('product', $line->product->slug) }}" class="cl-img"><img src="{{ media($line->product->image) }}" alt="{{ $line->product->name }}"></a>
                            <div class="cl-info">
                                <a href="{{ route('product', $line->product->slug) }}" class="cl-name">{{ $line->product->name }}</a>
                                <div class="cl-opts">{{ $line->options ?: $line->product->unit }}</div>
                                <div class="cl-unit">{{ money($line->price) }} each</div>
                                @unless ($line->enough_stock)
                                    <div class="warn">Only {{ max($line->product->stock, 0) }} left. Please reduce the quantity.</div>
                                @endunless
                            </div>
                            <form method="POST" action="{{ route('cart.update') }}" class="cl-qty">
                                @csrf
                                <input type="hidden" name="key" value="{{ $line->key }}">
                                <div class="qty">
                                    <button type="button" data-qty-step="-1" aria-label="Decrease">{!! icon('minus') !!}</button>
                                    <input type="number" name="qty" value="{{ $line->qty }}" min="0" max="20" data-qty-input aria-label="Quantity">
                                    <button type="button" data-qty-step="1" aria-label="Increase">{!! icon('plus') !!}</button>
                                </div>
                            </form>
                            <div class="cl-total" data-line-total>{{ money($line->total) }}</div>
                            <form method="POST" action="{{ route('cart.remove') }}" class="cl-remove">
                                @csrf
                                <input type="hidden" name="key" value="{{ $line->key }}">
                                <button class="icon-btn" data-line-remove aria-label="Remove {{ $line->product->name }}">{!! icon('trash') !!}</button>
                            </form>
                        </div>
                    @endforeach
                    <a href="{{ route('shop') }}" class="link-arrow back-link">{!! icon('arrow-left') !!} Continue shopping</a>
                </div>

                <aside class="summary">
                    <h3>Order summary</h3>
                    @php $free = (float) setting('free_shipping_min', 0); $net = $subtotal - $bulk_discount; @endphp
                    @if ($free > 0)
                        <div class="free-bar">
                            @if ($net >= $free) {!! icon('check-circle') !!} You have unlocked free delivery. @else Add <strong>{{ money($free - $net) }}</strong> more for free delivery. @endif
                            <div class="track"><div class="fill" style="width: {{ min(100, round($net / $free * 100)) }}%"></div></div>
                        </div>
                    @endif
                    <div class="sum-lines">
                        <div class="sum-row"><span>Subtotal (<span data-sum-count>{{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }}</span>)</span><span data-sum="subtotal">{{ money($subtotal) }}</span></div>
                        @if ($bulk_discount > 0)
                            <div class="sum-row disc"><span>Buy more, save {{ rtrim(rtrim(number_format($tier['current']['percent'], 2), '0'), '.') }}%</span><span data-sum="bulk">- {{ money($bulk_discount) }}</span></div>
                        @endif
                        @if ($coupon)
                            <div class="sum-row disc"><span>Coupon ({{ $coupon->code }})</span><span data-sum="discount">- {{ money($discount) }}</span></div>
                        @endif
                        <div class="sum-row"><span>Delivery</span><span class="muted">Calculated at checkout</span></div>
                        <div class="sum-row total"><span>Total</span><span data-sum="total">{{ money($subtotal - $bulk_discount - $discount) }}</span></div>
                    </div>

                    @if ($coupon)
                        <form method="POST" action="{{ route('cart.coupon') }}" class="coupon-form">
                            @csrf
                            <input type="hidden" name="remove" value="1">
                            <span class="coupon-on">{!! icon('tag') !!} <strong>{{ $coupon->code }}</strong> applied</span>
                            <button class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('cart.coupon') }}" class="coupon-form">
                            @csrf
                            <input class="input" name="code" placeholder="Promo code" value="{{ old('code') }}" aria-label="Promo code">
                            <button class="btn btn-outline">Apply</button>
                        </form>
                        @if (session('coupon_error') || $coupon_error)
                            <div class="error">{{ session('coupon_error') ?: $coupon_error }}</div>
                        @endif
                    @endif

                    <a href="{{ route('checkout') }}" class="btn btn-block btn-lg">Proceed to checkout {!! icon('arrow-right', 'icon icon-end') !!}</a>
                    <div class="secure">{!! icon('shield-check') !!} Cash on delivery available</div>
                </aside>
            </div>
        @endif
    </div>
</section>
@endsection
