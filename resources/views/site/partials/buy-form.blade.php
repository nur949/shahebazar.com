{{-- Shared option picker and add-to-cart form (product page and quick view). --}}
@php
    $colors = $product->color_options;
    $variants = $product->variant_options;
    $low = (int) setting('low_stock_threshold', 5);
    $prefix = $prefix ?? 'p';
    $hotline = setting('hotline') ?: setting('phone');
    $full = $full ?? false;
@endphp
<form data-add-to-cart method="POST" action="{{ route('cart.add') }}" class="buy-form">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">

    @if (count($variants) > 1)
        <div class="opt-group">
            <div class="opt-head">Size: <span x-text="variant">{{ $variants[0]['label'] }}</span></div>
            <div class="variant-opts">
                @foreach ($variants as $v)
                    <input type="radio" name="variant" id="{{ $prefix }}v{{ $loop->index }}" value="{{ $v['label'] }}" @checked($loop->first)
                           data-price="{{ money($v['final']) }}" data-old="{{ $v['on_sale'] ? money($v['price']) : '' }}" data-save="{{ $v['on_sale'] ? round(100 - $v['final'] / $v['price'] * 100).'% off' : '' }}">
                    <label for="{{ $prefix }}v{{ $loop->index }}">{{ $v['label'] }}</label>
                @endforeach
            </div>
        </div>
    @elseif (count($variants) === 1)
        <input type="hidden" name="variant" value="{{ $variants[0]['label'] }}">
    @endif

    @if ($colors)
        <div class="opt-group">
            <div class="opt-head">Colour: <span x-text="color">{{ $colors[0]['name'] }}</span></div>
            <div class="color-opts">
                @foreach ($colors as $c)
                    <input type="radio" name="color" id="{{ $prefix }}c{{ $loop->index }}" value="{{ $c['name'] }}" @checked($loop->first)>
                    <label for="{{ $prefix }}c{{ $loop->index }}" title="{{ $c['name'] }}"><i style="background: {{ $c['hex'] }}"></i><span>{{ $c['name'] }}</span></label>
                @endforeach
            </div>
        </div>
    @endif

    @if ($product->in_stock)
        <div class="buy-row" data-buy-anchor>
            <div class="qty">
                <button type="button" x-on:click="dec" aria-label="Decrease quantity">{!! icon('minus') !!}</button>
                <input type="number" name="qty" value="1" min="1" max="{{ min($product->stock, 20) }}" x-bind:value="qty" x-on:change="setQty" aria-label="Quantity">
                <button type="button" x-on:click="inc" aria-label="Increase quantity">{!! icon('plus') !!}</button>
            </div>
            <button type="submit" class="btn btn-outline">{!! icon('cart') !!} Add to Cart</button>
            <button type="submit" name="buy_now" value="1" class="btn btn-buy">Order Now</button>
        </div>
    @endif
</form>

@if ($product->in_stock && $product->stock <= $low)
    <p class="stock-line low">Only {{ $product->stock }} left in stock</p>
@elseif (! $product->in_stock)
    <p class="stock-line out">Out of stock right now</p>
@endif

@if ($full && $hotline)
    <p class="call-line">
        {!! icon('phone') !!} Call to order: <a href="tel:{{ preg_replace('/[^\d+]/', '', $hotline) }}">{{ $hotline }}</a>
        @if ($wa = setting('whatsapp'))
            <span class="sep">or</span> <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}?text={{ rawurlencode('I want to order: '.$product->name) }}" target="_blank" rel="noopener" class="wa-link">{!! icon('whatsapp') !!} WhatsApp us</a>
        @endif
    </p>
@endif

@unless ($product->in_stock)
    <form class="notify-form" method="POST" action="{{ route('product.notify', $product->slug) }}" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass">
        @csrf
        <p class="notify-title">Tell me when it is back</p>
        <div class="inline-form">
            <input class="input" name="contact" placeholder="Mobile number or email" required aria-label="Mobile number or email">
            <button class="btn" x-bind:class="btnClass">Notify me</button>
        </div>
        <div class="error" data-error-for="contact"></div>
        <p class="form-ok" x-show="hasMessage" x-text="message"></p>
    </form>
@endunless
