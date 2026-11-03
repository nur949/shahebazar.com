@php
    /** @var \App\Models\Product $product */
    $url = route('product', $product->slug);
    $variants = $product->variant_options;
    // Colours need a choice in the quick view; sizes are picked right on the card.
    $hasOptions = count($product->color_options) > 1;
    $saved = $product->on_sale ? (int) round((float) $product->price - (float) $product->final_price) : 0;
    $tag = $product->is_featured ? 'Most Picked' : ($product->is_new ? 'New' : null);
    $firstVariant = $variants[0]['label'] ?? null;
    $unit = $firstVariant ?: $product->unit;
    $cartRaw = \App\Support\Cart::raw();
    $cartKey = \App\Support\Cart::key($product->id, null, $firstVariant);
    $inCart = (int) ($cartRaw[$cartKey] ?? 0);
@endphp
<article class="pcard sw-card reveal" data-id="{{ $product->id }}" data-cat="{{ $product->category_id }}">
    @if (! $product->in_stock)
        <span class="sw-ribbon is-out">STOCK<br>OUT</span>
    @elseif ($saved > 0)
        <span class="sw-ribbon">{{ money($saved) }}<br>OFF</span>
    @endif
    @if ($tag)<span class="sw-tag {{ $tag === 'New' ? 'is-new' : '' }}">{{ $tag }}</span>@endif

    <a href="{{ $url }}" class="pcard-media sw-card-img" aria-label="{{ $product->name }}">
        @if ($product->image)
            <img src="{{ media($product->image) }}" alt="{{ $product->name }}" class="main" loading="lazy" width="400" height="400">
        @endif
    </a>

    <div class="sw-card-body">
        <p class="sw-deliv">{{ setting('card_delivery_note', 'Delivery in 24 to 72 hours') }}</p>
        <h3 class="sw-card-name"><a href="{{ $url }}">{{ $product->name }}</a></h3>
        <div class="sw-price">
            <del data-v-del @unless ($product->on_sale) style="display:none" @endunless>{{ $product->on_sale ? money($product->price) : '' }}</del>
            <strong data-v-price>{{ money($product->final_price) }}</strong>
            @if ($unit)<span class="sw-per" data-v-unit>Per {{ $unit }}</span>@endif
        </div>

        @if (! $product->in_stock)
            <button type="button" class="sw-add is-off" disabled>Out of Stock</button>
        @elseif ($hasOptions)
            <button type="button" class="sw-add" data-quick="{{ route('product.quick', $product->slug) }}">{!! icon('plus') !!} Add to Bag</button>
        @else
            {{-- "Add to Bag" turns into a - qty + stepper once the item is in the bag. --}}
            <div class="pc-cart sw-cart-ctl" x-data="cardCart" data-key="{{ $cartKey }}" data-id="{{ $product->id }}" data-variant="{{ $firstVariant }}" data-qty="{{ $inCart }}" data-max="{{ min($product->stock, 20) }}">
                @if (count($variants) > 1)
                    <select class="sw-vsel" aria-label="Choose size" x-on:change="pick">
                        @foreach ($variants as $v)
                            @php $vKey = \App\Support\Cart::key($product->id, null, $v['label']); @endphp
                            <option value="{{ $v['label'] }}" data-key="{{ $vKey }}" data-qty="{{ (int) ($cartRaw[$vKey] ?? 0) }}" data-price="{{ money($v['final']) }}" data-del="{{ $v['on_sale'] ? money($v['price']) : '' }}">{{ $v['label'] }}</option>
                        @endforeach
                    </select>
                @endif
                <button type="button" class="sw-add" x-show="isZero" x-on:click="add" x-bind:class="busyClass" @if ($inCart) style="display:none" @endif>{!! icon('plus') !!} Add to Bag</button>
                <div class="pc-stepper sw-step" x-show="hasQty" x-bind:class="busyClass" @unless ($inCart) style="display:none" @endunless>
                    <button type="button" x-on:click="dec" aria-label="One less">{!! icon('minus') !!}</button>
                    <b x-text="qty">{{ $inCart }}</b>
                    <button type="button" x-on:click="inc" x-bind:disabled="atMax" aria-label="One more">{!! icon('plus') !!}</button>
                </div>
            </div>
        @endif
    </div>
</article>
