<section class="section">
    <div class="wrap">
        <div class="sec-head">
            <h2 class="sec-title">You may also like</h2>
            @if ($product->category)
                <a href="{{ route('collection', $product->category->slug) }}" class="link-arrow">More {{ $product->category->name }} {!! icon('arrow-right') !!}</a>
            @endif
        </div>
        @include('site.partials.product-slider', ['products' => $products])
    </div>
</section>
