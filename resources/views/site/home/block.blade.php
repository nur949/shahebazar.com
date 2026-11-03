@php
    // Up to 9 products: a grid of 8 with a ninth as the big picture. More than that: every product in a carousel
    // beside the category photo, so nothing is left out (Gadget has many).
    $isCarousel = $row->homeProducts->count() > 9;
    $realPhoto = $row->image && ! str_ends_with($row->image, '.svg') ? $row->image : null;
    $cover = $isCarousel
        ? ($row->banner ?: ($realPhoto ?: $row->homeProducts->first()?->image))
        : ($row->banner ?: ($row->homeProducts->get(8)?->image ?: $row->homeProducts->first()?->image));
    // Full rows of four only, so the grid never ends with a lone card.
    $count = min($row->homeProducts->count(), 8);
    $gridProducts = $row->homeProducts->take($count >= 4 ? intdiv($count, 4) * 4 : $count);
@endphp
<section class="sw-sec">
    <div class="wrap">
        <div class="sw-block {{ $isCarousel ? 'is-carousel' : '' }}">
            <div class="sw-block-head">
                <h2>{{ $row->name }}</h2>
                <a href="{{ route('collection', $row->slug) }}">View All</a>
            </div>
            <div class="sw-block-body {{ $cover ? '' : 'no-cover' }}">
                @if ($cover)
                    <a href="{{ route('collection', $row->slug) }}" class="sw-block-cover" aria-label="{{ $row->name }}">
                        <img src="{{ media($cover) }}" alt="" loading="lazy">
                    </a>
                @endif
                @if ($isCarousel)
                    <div class="sw-block-slider">
                        @include('site.partials.product-slider', ['products' => $row->homeProducts])
                    </div>
                @else
                    <div class="sw-grid4">
                        @include('site.partials.product-grid', ['products' => $gridProducts, 'bare' => true])
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
