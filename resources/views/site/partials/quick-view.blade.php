@php $images = $product->all_images; @endphp
<div class="qv" x-data="productForm" data-max="{{ min($product->stock, 20) }}">
    <div class="qv-media" x-data="gallery">
        <div class="qv-main">
            @if ($images)<img src="{{ media($images[0]) }}" alt="{{ $product->name }}" data-main-img>@endif
            @if ($product->on_sale && $product->in_stock)<span class="tag tag-off">{{ $product->discount_percent }}% off</span>@endif
        </div>
        @if (count($images) > 1)
            <div class="qv-thumbs">
                @foreach ($images as $img)
                    <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-thumb data-src="{{ media($img) }}" x-on:click="pick" aria-label="Image {{ $loop->iteration }}">
                        <img src="{{ media($img) }}" alt="" loading="lazy">
                    </button>
                @endforeach
            </div>
        @endif
    </div>
    <div class="qv-info">
        <span class="eyebrow">{{ collect([$product->category?->name, $product->unit])->filter()->implode(' / ') }}</span>
        <h3 class="qv-name">{{ $product->name }}</h3>
        @if ($product->reviews_count > 0)
            <div class="qv-rating">@include('site.partials.stars', ['rating' => $product->rating_avg]) <span>{{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }}</span></div>
        @endif
        @include('site.partials.price-block')
        @if ($product->short_description)<p class="pdp-short">{{ \Illuminate\Support\Str::limit($product->short_description, 160) }}</p>@endif
        @include('site.partials.buy-form', ['prefix' => 'qv'.$product->id])
        <div class="qv-foot">
            <button type="button" class="link-btn" data-wish="{{ $product->id }}">{!! icon('heart', 'icon i-off') !!}{!! icon('heart-fill', 'icon i-on') !!} Wishlist</button>
            <a href="{{ route('product', $product->slug) }}" class="link-arrow">Full details {!! icon('arrow-right') !!}</a>
        </div>
    </div>
</div>
