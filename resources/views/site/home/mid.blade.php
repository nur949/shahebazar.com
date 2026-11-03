@if ($midBanners->isNotEmpty())
    <section class="sw-sec">
        <div class="wrap sw-banners count-{{ min($midBanners->count(), 3) }}">
            @foreach ($midBanners as $b)
                @if ($b->image)
                    <a href="{{ $b->url ?: route('shop') }}" class="sw-banner" aria-label="{{ plain($b->title) }}">
                        <img src="{{ media($b->image) }}" alt="{{ plain($b->title) }}" loading="lazy">
                    </a>
                @endif
            @endforeach
        </div>
    </section>
@endif
