{{-- Promo banner (mid page, shop top): image only, the artwork carries the message. --}}
@if ($b->image)
    <a href="{{ $b->url ?: route('shop') }}" class="promo-banner" aria-label="{{ plain($b->title) }}">
        <img src="{{ media($b->image) }}" alt="{{ plain($b->title) }}" loading="lazy" width="1600" height="560">
    </a>
@endif
