@php $suggest = $suggest ?? collect(); $net = $subtotal - $bulk_discount; @endphp
<div class="drawer-body cd-body">
    @forelse ($lines as $line)
        <div class="cd-line" data-line="{{ $line->key }}" data-qty="{{ $line->qty }}">
            <a href="{{ route('product', $line->product->slug) }}" class="cd-img"><img src="{{ media($line->product->image) }}" alt=""></a>
            <div class="cd-info">
                <a href="{{ route('product', $line->product->slug) }}" class="cd-name">{{ $line->product->name }}@if ($line->options) <span>{{ $line->options }}</span>@endif</a>
                <div class="cd-calc">
                    <span class="cd-qty">
                        <button type="button" data-step="-1" aria-label="Decrease">-</button>
                        <input type="number" class="cd-qty-input" value="{{ $line->qty }}" min="0" max="20" inputmode="numeric" data-drawer-qty aria-label="Quantity">
                        <button type="button" data-step="1" aria-label="Increase">+</button>
                    </span>
                    <span class="cd-math">&times; {{ money($line->price) }} = <strong>{{ money($line->total) }}</strong></span>
                </div>
            </div>
            <button type="button" class="cd-remove" data-remove="{{ $line->key }}" aria-label="Remove {{ $line->product->name }}">{!! icon('x') !!}</button>
        </div>
    @empty
        <div class="mini-empty">
            {!! icon('cart') !!}
            <p>Your cart is empty.</p>
            <a href="{{ route('shop') }}" class="btn btn-outline btn-sm">Start shopping</a>
        </div>
    @endforelse
</div>

<div class="cd-foot">
    @if ($suggest->isNotEmpty())
        <div class="cd-suggest" x-data="slider">
            <div class="cd-sg-head">
                <h4>You May Also Like</h4>
                <span class="cd-sg-nav">
                    <button type="button" x-on:click="prev" aria-label="Previous">{!! icon('chevron-left') !!}</button>
                    <button type="button" x-on:click="next" aria-label="Next">{!! icon('chevron-right') !!}</button>
                </span>
            </div>
            <div class="cd-sg-track" data-track>
                @foreach ($suggest as $p)
                    <div class="cd-sg-item">
                        <a href="{{ route('product', $p->slug) }}" class="cd-sg-img"><img src="{{ media($p->image) }}" alt="" loading="lazy"></a>
                        <div>
                            <a href="{{ route('product', $p->slug) }}" class="cd-sg-name">{{ $p->name }}@if ($p->unit) {{ $p->unit }}@endif</a>
                            <div class="cd-sg-price">{{ money($p->final_price) }}@if ($p->on_sale) <del>{{ money($p->price) }}</del>@endif</div>
                            <form data-add-to-cart data-quiet method="POST" action="{{ route('cart.add') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $p->id }}">
                                <button type="submit" class="cd-sg-add">{!! icon('plus') !!} Add</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($lines->isNotEmpty())
        @if ($bulk_discount > 0)
            <div class="sum-row disc"><span>Buy more, save more</span><span>- {{ money($bulk_discount) }}</span></div>
        @endif
        <div class="cd-total"><span>Total:</span><strong>{{ money($net) }}</strong></div>

        <a href="{{ route('checkout') }}" class="cd-checkout">Checkout</a>
    @endif
</div>
