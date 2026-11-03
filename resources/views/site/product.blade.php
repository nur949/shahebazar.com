@extends('layouts.site')
@section('title', $product->meta_title ?: $product->name)
@section('description', $product->meta_description ?: $product->short_description)
@section('og_image', media($product->image))
@section('og_type', 'product')
@section('body_class', 'page-product')

@php
    $images = $product->all_images;
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => array_map('media', $images),
        'description' => strip_tags((string) ($product->short_description ?: $product->description)),
        'sku' => $product->sku,
        'brand' => ['@type' => 'Brand', 'name' => $product->brand ?: setting('site_name', 'Shahe Bazar')],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'BDT',
            'price' => number_format($product->final_price, 2, '.', ''),
            'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => route('product', $product->slug),
        ],
    ];
    if ($product->reviews_count > 0) {
        $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $product->rating_avg, 'reviewCount' => $product->reviews_count];
    }
    $tiers = \App\Support\Cart::tiers();
    $inside = (float) setting('shipping_inside_dhaka', 70);
    $outside = (float) setting('shipping_outside_dhaka', 130);
    $free = (float) setting('free_shipping_min', 0);
    $perUnit = $product->variant_options[0]['label'] ?? $product->unit;
    $shareUrl = route('product', $product->slug);
    $payMethods = array_values(array_filter([
        'Cash on delivery',
        setting('bkash_enabled') ? 'bKash' : null,
        setting('nagad_enabled') ? 'Nagad' : null,
    ]));
@endphp

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div x-data="trackView" data-id="{{ $product->id }}"></div>
<section class="section-sm pdp-section" x-data="productForm" data-max="{{ min($product->stock, 20) }}" data-sticky="1">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><span>/</span>
            @if ($product->category)<a href="{{ route('collection', $product->category->slug) }}">{{ $product->category->name }}</a><span>/</span>@endif
            @if ($product->subcategory)<a href="{{ route('collection', $product->subcategory->slug) }}">{{ $product->subcategory->name }}</a><span>/</span>@endif
            <span>{{ $product->name }}</span>
        </nav>

        <div class="pdp sw-pdp">
            <div class="gallery {{ count($images) > 1 ? '' : 'single' }}" x-data="gallery">
                <div class="gallery-main" x-bind:class="mainClass" x-on:click="toggleZoom" x-on:mousemove="move">
                    @if ($images)
                        <img src="{{ media($images[0]) }}" alt="{{ $product->name }}" data-main-img>
                    @endif
                    @if ($product->on_sale && $product->in_stock)<span class="pdp-off">{{ $product->discount_percent }}% off</span>@endif
                </div>
                @if (count($images) > 1)
                    <div class="gallery-thumbs">
                        @foreach ($images as $img)
                            <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-thumb data-src="{{ media($img) }}" x-on:click="pick" aria-label="View image {{ $loop->iteration }}">
                                <img src="{{ media($img) }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="pdp-info">
                <h1>{{ $product->name }}</h1>
                @if ($product->reviews_count > 0)
                    <a href="#details" class="pdp-rating" x-on:click="openReviews">@include('site.partials.stars', ['rating' => $product->rating_avg]) <span>{{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }}</span></a>
                @endif

                @include('site.partials.price-block')
                @if ($perUnit)<p class="sw-pdp-per">Per <span @if (count($product->variant_options) > 1) x-text="variant" @endif>{{ $perUnit }}</span></p>@endif

                @if ($product->short_description)<p class="pdp-short">{{ $product->short_description }}</p>@endif

                @if ($tiers)
                    <p class="tier-line">Buy more, pay less:
                        @foreach ($tiers as $min => $pct){{ $min }}{{ $loop->last ? '+' : '' }} items {{ rtrim(rtrim(number_format($pct, 2), '0'), '.') }}% off{{ $loop->last ? '' : ', ' }}@endforeach
                    </p>
                @endif

                @include('site.partials.buy-form', ['prefix' => 'p', 'full' => true])

                @if ($product->category)
                    <div class="sw-pdp-tags">
                        <span>Tags:</span>
                        <a href="{{ route('collection', $product->category->slug) }}">{{ $product->category->name }}</a>
                        @if ($product->subcategory)<a href="{{ route('collection', $product->subcategory->slug) }}">{{ $product->subcategory->name }}</a>@endif
                    </div>
                @endif
            </div>

            {{-- Right column: product facts, sharing, delivery and payment options. --}}
            <aside class="sw-pdp-side">
                <dl class="sw-pdp-facts">
                    @if ($product->sku)<div><dt>SKU</dt><dd>{{ $product->sku }}</dd></div>@endif
                    <div><dt>Availability</dt><dd class="{{ $product->in_stock ? 'in' : 'out' }}">{{ $product->in_stock ? 'In stock' : 'Out of stock' }}</dd></div>
                    @if ($product->brand)<div><dt>Brand</dt><dd>{{ $product->brand }}</dd></div>@endif
                    @if ($product->category)<div><dt>Category</dt><dd><a href="{{ route('collection', $product->category->slug) }}">{{ $product->category->name }}</a></dd></div>@endif
                </dl>

                <div class="sw-pdp-actions">
                    <button type="button" class="link-btn wish-line" data-wish="{{ $product->id }}">{!! icon('heart', 'icon i-off') !!}{!! icon('heart-fill', 'icon i-on') !!} <span>Add to wishlist</span></button>
                    {{-- Brand-coloured share buttons. Instagram has no web share link, so it opens the phone's share sheet or copies the link. --}}
                    <div class="sw-share" x-data="shareLink" data-url="{{ $shareUrl }}" data-title="{{ $product->name }}">
                        <span>Share</span>
                        <a class="is-fb" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($shareUrl) }}" target="_blank" rel="noopener" aria-label="Share on Facebook">{!! icon('facebook') !!}</a>
                        <a class="is-wa" href="https://wa.me/?text={{ rawurlencode($product->name.' '.$shareUrl) }}" target="_blank" rel="noopener" aria-label="Share on WhatsApp">{!! icon('whatsapp') !!}</a>
                        <button type="button" class="is-ig" x-on:click="native" aria-label="Share on Instagram">{!! icon('instagram') !!}</button>
                        <a class="is-tg" href="https://t.me/share/url?url={{ rawurlencode($shareUrl) }}&amp;text={{ rawurlencode($product->name) }}" target="_blank" rel="noopener" aria-label="Share on Telegram">{!! icon('send') !!}</a>
                        <a class="is-x" href="https://twitter.com/intent/tweet?url={{ rawurlencode($shareUrl) }}&amp;text={{ rawurlencode($product->name) }}" target="_blank" rel="noopener" aria-label="Share on X">{!! icon('x-social') !!}</a>
                    </div>
                </div>

                {{-- Delivery estimator: pick an area to see the charge and time (no page reload). --}}
                <div class="ship-est" x-data="shipEstimate" data-inside="{{ $inside }}" data-outside="{{ $outside }}" data-free="{{ $free }}" data-currency="{{ setting('currency_symbol', 'Tk') }}">
                    <div class="se-head">{!! icon('truck') !!} Delivery to</div>
                    <div class="se-opts">
                        <button type="button" class="se-opt active" data-area="inside" x-on:click="pick">Inside Dhaka</button>
                        <button type="button" class="se-opt" data-area="outside" x-on:click="pick">Outside Dhaka</button>
                    </div>
                    <p class="se-text"><strong x-text="charge">{{ money($inside) }}</strong> <span x-text="eta">delivered in 24 to 72 hours</span>.</p>
                </div>

                <div class="sw-pay">
                    <div class="se-head">{!! icon('cash') !!} Payment methods</div>
                    <ul>
                        @foreach ($payMethods as $method)<li>{{ $method }}</li>@endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    @if ($product->in_stock)
        <div class="sticky-buy" x-bind:class="stickyClass">
            <div class="wrap sticky-inner">
                <img src="{{ media($product->image) }}" alt="">
                <div class="sb-text"><strong>{{ $product->name }}</strong><span x-text="price">{{ money($product->final_price) }}</span></div>
                <button type="button" class="btn" data-sticky-btn x-on:click="stickyAdd">{!! icon('cart') !!} Add to Cart</button>
            </div>
        </div>
    @endif
</section>

<section class="section-sm" id="details">
    <div class="wrap">
        <div class="pdp-tabs sw-pdp-tabs" x-data="accountTabs" x-on:open-reviews.window="showReviews">
            <div class="tabs" role="tablist">
                <button type="button" class="active" data-pane="description" x-on:click="pick">Overview</button>
                <button type="button" data-pane="reviews" x-on:click="pick">Reviews ({{ $product->reviews_count }})</button>
            </div>

            <div class="tab-body is-active" data-pane-body="description">
                <div class="prose pdp-desc-text">
                    @if ($product->description)
                        {!! $product->description !!}
                    @else
                        <p>{{ $product->short_description }}</p>
                    @endif
                </div>
                @if ($product->specifications)
                    <table class="spec-table">
                        @foreach ($product->specifications as $s)
                            <tr><th>{{ $s['label'] }}</th><td>{{ $s['value'] }}</td></tr>
                        @endforeach
                    </table>
                @endif
            </div>

            <div class="tab-body" data-pane-body="reviews">
                <div class="reviews-layout">
                    <div>
                        @if ($product->reviews_count > 0)
                            <div class="rating-big">
                                <b>{{ number_format($product->rating_avg, 1) }}</b>
                                <div>@include('site.partials.stars', ['rating' => $product->rating_avg])<span class="muted">{{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }}</span></div>
                            </div>
                            <div class="rating-bars">
                                @for ($s = 5; $s >= 1; $s--)
                                    @php $c = (int) ($breakdown[$s] ?? 0); @endphp
                                    <div><span>{{ $s }}</span><i><em style="width: {{ $product->reviews_count ? round($c / $product->reviews_count * 100) : 0 }}%"></em></i><span>{{ $c }}</span></div>
                                @endfor
                            </div>
                        @else
                            <p class="muted">No reviews yet.</p>
                        @endif

                        <form class="review-form" method="POST" action="{{ route('product.review', $product->slug) }}" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass">
                            @csrf
                            <h4>Write a review</h4>
                            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                            <div class="star-pick" x-data="starPicker">
                                <input type="hidden" name="rating" value="5">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" data-star="{{ $i }}" x-on:click="pick" aria-label="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">{!! icon('star') !!}</button>
                                @endfor
                            </div>
                            <div class="form-grid">
                                <div class="field"><input class="input" name="name" placeholder="Your name" required aria-label="Your name"><div class="error" data-error-for="name"></div></div>
                                <div class="field"><input class="input" name="phone" placeholder="Mobile (not shown)" aria-label="Mobile"></div>
                                <div class="field full"><textarea class="textarea" name="comment" rows="3" placeholder="Your review" required aria-label="Review"></textarea><div class="error" data-error-for="comment"></div></div>
                            </div>
                            <button class="btn" x-bind:class="btnClass">Submit review</button>
                            <p class="form-ok" x-show="hasMessage" x-text="message"></p>
                        </form>
                    </div>
                    <div class="review-list" x-data="moreList" x-bind:class="listClass">
                        @forelse ($reviews as $r)
                            <article class="rv {{ $loop->index >= 5 ? 'extra' : '' }}">
                                <div class="rv-head">
                                    <span class="av">{{ strtoupper(mb_substr($r->name, 0, 1)) }}</span>
                                    <div><strong>{{ $r->name }}</strong><div class="muted">{{ dhaka_time($r->created_at, 'd M Y') }}</div></div>
                                    @include('site.partials.stars', ['rating' => $r->rating])
                                </div>
                                <p>{{ $r->comment }}</p>
                            </article>
                        @empty
                            <p class="muted">Be the first to review this product.</p>
                        @endforelse
                        @if ($reviews->count() > 5)
                            <button type="button" class="btn btn-outline btn-sm" x-on:click="toggle" x-text="label">Show more</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Related products load with AJAX when the shopper scrolls near them. --}}
<div class="lazy-sec" x-data="lazySection" data-src="{{ route('product.related', $product->slug) }}" aria-busy="true">
    <div class="wrap">
        <div class="sk-head"><i></i><i></i></div>
        <div class="sk-row">@for ($i = 0; $i < 5; $i++)<div class="sk-card"><i></i><i></i><i></i></div>@endfor</div>
    </div>
</div>

<section class="section-sm" x-data="productList" data-source="recent" data-limit="5" data-exclude="{{ $product->id }}" x-show="showList">
    <div class="wrap">
        <div class="sec-head"><h2 class="sec-title sm">Recently viewed</h2></div>
        <div class="product-grid" data-list-grid></div>
    </div>
</section>
@endsection
