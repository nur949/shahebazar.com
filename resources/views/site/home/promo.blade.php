{{-- Two photo banners promoting categories: title, short line and a "Shop Now" button over a dark fade. --}}
<section class="sw-sec">
    <div class="wrap sw-promos">
        @foreach ($promos as $p)
            <a href="{{ route('collection', $p['slug']) }}" class="sw-promo">
                <img src="{{ media($p['image']) }}" alt="" loading="lazy">
                <span class="sw-promo-text">
                    <strong>{{ $p['name'] }}</strong>
                    <span>{{ $p['tagline'] ?: 'Fresh picks in '.$p['name'].', delivered to your door' }}</span>
                    <em>Shop Now</em>
                </span>
            </a>
        @endforeach
    </div>
</section>
