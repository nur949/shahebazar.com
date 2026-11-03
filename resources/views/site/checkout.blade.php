@extends('layouts.site')
@section('title', 'Checkout')
@section('body_class', 'page-checkout')

@php
    $insideFee = \App\Support\Cart::shippingFee('inside', $subtotal - $bulk_discount - $discount);
    $outsideFee = \App\Support\Cart::shippingFee('outside', $subtotal - $bulk_discount - $discount);
    $methods = \App\Models\Order::enabledPaymentMethods();
    $pm = old('payment_method', 'cod');
    $logos = ['bkash' => 'bkash.png', 'nagad' => 'nagad.png'];
@endphp

@section('content')
<section class="section-sm">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('cart') }}">Cart</a><span>/</span><span>Checkout</span></nav>
        <h1 class="title-lg">Checkout</h1>

        @if ($errors->any())
            <div class="alert alert-err">
                @if ($errors->has('cart')){{ $errors->first('cart') }}@else Please check the highlighted fields. @endif
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.place') }}" class="cart-layout checkout-layout" data-capture="{{ route('checkout.capture') }}" x-data="checkout" x-on:submit="submitting"
              data-subtotal="{{ $subtotal }}" data-discount="{{ $discount + $bulk_discount }}" data-bulk="{{ $bulk_discount }}" data-coupon="{{ $coupon?->code }}" data-coupon-text="{{ $coupon ? '- '.money($discount) : '' }}" data-currency="{{ setting('currency_symbol', 'Tk') }}" novalidate>
            @csrf
            <div class="co-main">
                @if ($customer)
                    <div class="signed-note">{!! icon('user') !!} <span>Signed in as <strong>{{ $customer->name }}</strong>. This order will be saved to your account.</span></div>
                @else
                    <div class="signed-note">{!! icon('user') !!} <span>No account needed. Have one? <a href="{{ route('account.login', ['next' => 'checkout']) }}">Sign in</a> for faster checkout.</span></div>
                @endif

                <div class="co-card">
                    <div class="step-title"><b>1</b> Delivery details</div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="customer_name">Full name *</label>
                            <input class="input @error('customer_name') is-invalid @enderror" id="customer_name" name="customer_name" value="{{ old('customer_name', $customer?->name) }}" required autocomplete="name">
                            @error('customer_name')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label for="phone">Mobile number *</label>
                            <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" inputmode="numeric" placeholder="01XXXXXXXXX" value="{{ old('phone', $customer?->phone) }}" required autocomplete="tel">
                            @error('phone')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field full">
                            <label for="address">Full address *</label>
                            <textarea class="textarea @error('address') is-invalid @enderror" id="address" name="address" rows="2" placeholder="House, road, area, thana" required autocomplete="street-address">{{ old('address', $customer?->address) }}</textarea>
                            @error('address')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label for="city">District</label>
                            <input class="input" id="city" name="city" value="{{ old('city', $customer?->city) }}" autocomplete="address-level2" placeholder="For example Dhaka">
                        </div>
                        <div class="field">
                            <label for="email">Email (optional)</label>
                            <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $customer?->email) }}" autocomplete="email">
                            @error('email')<div class="error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="co-card">
                    <div class="step-title"><b>2</b> Delivery area</div>
                    <div class="choice-grid">
                        <label class="choice">
                            <input type="radio" name="area" value="inside" data-fee="{{ $insideFee }}" @checked(old('area', $area) === 'inside')>
                            <div><div class="t">Inside Dhaka</div><div class="d">Usually 24 to 72 hours</div></div>
                            <span class="r">{{ $insideFee > 0 ? money($insideFee) : 'Free' }}</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="area" value="outside" data-fee="{{ $outsideFee }}" @checked(old('area', $area) === 'outside')>
                            <div><div class="t">Outside Dhaka</div><div class="d">Usually 2 to 4 days</div></div>
                            <span class="r">{{ $outsideFee > 0 ? money($outsideFee) : 'Free' }}</span>
                        </label>
                    </div>
                </div>

                <div class="co-card">
                    <div class="step-title"><b>3</b> Payment</div>
                    <div class="choice-grid">
                        @foreach ($methods as $key => $label)
                            <label class="choice">
                                <input type="radio" name="payment_method" value="{{ $key }}" @checked($pm === $key)>
                                <div>
                                    <div class="t">{{ $label }}</div>
                                    <div class="d">{{ $key === 'cod' ? 'Pay in cash when your order arrives' : 'Send money, then enter the transaction ID' }}</div>
                                </div>
                                @if (isset($logos[$key]))<img src="{{ asset('assets/pay/'.$logos[$key]) }}" alt="" class="pay-logo">@else{!! icon('cash') !!}@endif
                            </label>
                        @endforeach
                    </div>

                    @foreach (['bkash' => 'bkashOn', 'nagad' => 'nagadOn'] as $key => $flag)
                        @if (isset($methods[$key]))
                            <div class="pay-panel pay-{{ $key }}" x-show="{{ $flag }}" @if ($pm !== $key) style="display:none" @endif>
                                <ol class="pay-steps">
                                    <li>Open your {{ $methods[$key] }} app and choose <strong>{{ setting($key.'_type', 'Personal') === 'Merchant' ? 'Payment' : (setting($key.'_type') === 'Agent' ? 'Cash Out' : 'Send Money') }}</strong>.</li>
                                    <li>Send <strong x-text="total">{{ money($total) }}</strong> to <strong class="pay-num">{{ setting($key.'_number', 'our number') }}</strong> ({{ setting($key.'_type', 'Personal') }}).</li>
                                    <li>Enter the number you paid from and the transaction ID below.</li>
                                </ol>
                                @if ($ins = setting($key.'_instructions'))<p class="muted small">{{ $ins }}</p>@endif
                            </div>
                        @endif
                    @endforeach
                    @if (count($methods) > 1)
                        <div class="form-grid pay-fields" x-show="mobileOn" @if ($pm === 'cod') style="display:none" @endif>
                            <div class="field">
                                <label for="sender_number">Paid from number</label>
                                <input class="input @error('sender_number') is-invalid @enderror" id="sender_number" name="sender_number" type="tel" inputmode="numeric" value="{{ old('sender_number') }}" placeholder="01XXXXXXXXX">
                                @error('sender_number')<div class="error">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="transaction_id">Transaction ID</label>
                                <input class="input @error('transaction_id') is-invalid @enderror" id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="For example 9A7B6C5D4E">
                                @error('transaction_id')<div class="error">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endif

                    <div class="field" style="margin-top:18px">
                        <label for="note">Order note (optional)</label>
                        <textarea class="textarea" id="note" name="note" rows="2" placeholder="Delivery time, landmark or anything we should know">{{ old('note') }}</textarea>
                    </div>
                </div>
            </div>

            <aside class="summary">
                <h3>Your order <span class="muted">({{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }})</span></h3>
                <div class="checkout-items">
                    @foreach ($lines as $line)
                        <div class="co-item">
                            <div class="ph"><img src="{{ media($line->product->image) }}" alt=""><span class="q">{{ $line->qty }}</span></div>
                            <div>
                                <div class="n">{{ $line->product->name }}</div>
                                <div class="o">{{ $line->options ?: $line->product->unit }}</div>
                            </div>
                            <div class="p">{{ money($line->total) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="sum-lines">
                    <div class="sum-row"><span>Subtotal</span><span>{{ money($subtotal) }}</span></div>
                    @if ($bulk_discount > 0)
                        <div class="sum-row disc"><span>Buy more, save {{ rtrim(rtrim(number_format($tier['current']['percent'], 2), '0'), '.') }}%</span><span>- {{ money($bulk_discount) }}</span></div>
                    @endif
                    <div class="sum-row disc" x-show="hasCoupon" @unless ($coupon) style="display:none" @endunless><span>Coupon (<span x-text="couponCode">{{ $coupon?->code }}</span>)</span><span x-text="couponText">{{ $coupon ? '- '.money($discount) : '' }}</span></div>
                    <div class="sum-row"><span>Delivery</span><span x-text="ship">{{ $shipping > 0 ? money($shipping) : 'Free' }}</span></div>
                    <div class="sum-row total"><span>Total</span><span x-text="total">{{ money($total) }}</span></div>
                </div>
                <div class="co-coupon {{ $coupon ? 'has-coupon' : '' }}" x-data="couponBox" data-action="{{ route('cart.coupon') }}">
                    <div class="cc-apply">
                        <input class="input" data-coupon-input placeholder="Promo code" aria-label="Promo code" x-on:keydown="key" autocomplete="off">
                        <button type="button" class="btn btn-outline" x-on:click="apply" x-bind:class="btnClass">Apply</button>
                    </div>
                    <button type="button" class="link-btn cc-remove" x-on:click="remove">{!! icon('x') !!} Remove promo code</button>
                    <p class="form-ok small" x-show="hasMessage" x-text="message" style="display:none"></p>
                    <p class="error" x-show="hasError" x-text="error" style="display:none"></p>
                </div>
                <button type="submit" class="btn btn-buy btn-block btn-lg" style="margin-top:20px" x-bind:class="btnClass">{!! icon('check') !!} Confirm order</button>
                @if ($note = setting('checkout_note'))<p class="muted small" style="margin:12px 0 0;text-align:center">{{ $note }}</p>@endif
                <div class="secure">{!! icon('lock') !!} Your details are only used for delivery.</div>
            </aside>
        </form>
    </div>
</section>
@endsection
