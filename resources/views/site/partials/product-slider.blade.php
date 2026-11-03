<div class="pslider" x-data="slider">
    <div class="ps-track" data-track>
        @foreach ($products as $product)
            @include('site.partials.product-card')
        @endforeach
    </div>
    <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous products">{!! icon('chevron-left') !!}</button>
    <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More products">{!! icon('chevron-right') !!}</button>
</div>
