<section class="sw-sec">
    <div class="wrap">
        <div class="sw-head">
            <h2 class="sw-title">{{ $title }}</h2>
            <a href="{{ $link }}" class="sw-viewall">View All</a>
        </div>
        <div class="sw-grid">
            @include('site.partials.product-grid', ['products' => $products, 'bare' => true])
        </div>
    </div>
</section>
