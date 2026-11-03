{{-- Live price: switches with the chosen size (productForm in ui.js). --}}
<div class="pdp-price" data-base-price="{{ money($product->final_price) }}" data-base-old="{{ $product->on_sale ? money($product->price) : '' }}" data-base-save="{{ $product->on_sale ? $product->discount_percent.'% off' : '' }}">
    <strong class="{{ $product->on_sale ? 'is-sale' : '' }}" x-text="price">{{ money($product->final_price) }}</strong>
    <del x-show="hasOld" x-text="oldPrice" @unless ($product->on_sale) style="display:none" @endunless>{{ $product->on_sale ? money($product->price) : '' }}</del>
    <span class="save" x-show="hasSave" x-text="save" @unless ($product->on_sale) style="display:none" @endunless>{{ $product->on_sale ? $product->discount_percent.'% off' : '' }}</span>
</div>
