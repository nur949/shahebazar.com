<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = setting('site_name', 'Shahe Bazar');
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle ? $pageTitle.' | '.$siteName : setting('meta_title', $siteName);
        $metaDesc = trim($__env->yieldContent('description')) ?: setting('meta_description');
        $ogImage = trim($__env->yieldContent('og_image')) ?: media(setting('og_image'));
        $favicon = media(setting('favicon')) ?: logo_url();
        $hotline = setting('hotline') ?: setting('phone');
    @endphp
    <title>{{ $fullTitle }}</title>
    @if ($metaDesc)<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 160) }}">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    @if ($metaDesc)<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 200) }}">@endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#E90000">
    @if ($favicon)
        <link rel="icon" type="image/png" href="{{ $favicon }}">
        <link rel="apple-touch-icon" href="{{ $favicon }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/theme.css') }}?v={{ filemtime(public_path('assets/site/theme.css')) }}">
    @stack('head')
    <script nonce="{{ $cspNonce ?? '' }}">try{if(!sessionStorage.getItem('sb_splash')){document.documentElement.classList.add('show-splash');sessionStorage.setItem('sb_splash','1');}}catch(e){}</script>
    @if ($ga = setting('ga_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script nonce="{{ $cspNonce ?? '' }}">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($ga));</script>
    @endif
    @if ($px = setting('fb_pixel_id'))
        <script nonce="{{ $cspNonce ?? '' }}">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json($px));fbq('track','PageView');</script>
    @endif
</head>
<body class="@yield('body_class')" x-data="shell" x-on:keydown.escape.window="closeAll">
<a href="#main" class="sr-only">Skip to content</a>
<div class="splash" aria-hidden="true">
    <div class="splash-in">
        {!! brand_logo_html('splash-logo') !!}
        <span class="splash-bar"><i></i></span>
    </div>
</div>
<div class="nav-progress" data-nav-progress aria-hidden="true"></div>

@if ($announce = setting('announcement'))
    <div class="announce" x-data="announce" x-show="visible" data-hash="{{ substr(md5($announce), 0, 8) }}">
        <div class="wrap announce-inner">
            <span>{{ $announce }}@if ($lt = setting('announcement_link_text')) <a href="{{ setting('announcement_link_url', route('shop')) }}">{{ $lt }} {!! icon('chevron-right') !!}</a>@endif</span>
            <button type="button" class="announce-x" x-on:click="dismiss" aria-label="Dismiss announcement">{!! icon('x') !!}</button>
        </div>
    </div>
@endif

<header class="site-header sw-header" x-bind:class="headerClass">
    <div class="sw-top">
        <div class="wrap header-main sw-top-row">
            <button class="icon-btn nav-toggle" type="button" x-on:click="openNav" aria-label="Open menu">{!! icon('menu') !!}</button>

            <a href="{{ route('home') }}" class="brand sw-logo" aria-label="{{ $siteName }} home">
                @if (logo_url())
                    {!! brand_logo_html('', $siteName, 'width="110" height="42"') !!}
                @else
                    <span class="brand-word">{{ $siteName }}</span>
                @endif
            </a>

            <a href="{{ route('page', 'delivery-policy') }}" class="sw-pill sw-loc">{!! icon('map-pin') !!} <span>Delivery all over Bangladesh</span></a>

            <div class="hsearch" x-on:click.outside="closeSearch">
                <form class="hsearch-form" action="{{ route('shop') }}" method="GET" role="search" x-on:submit="searchSubmit">
                    <input type="search" name="q" value="{{ request()->routeIs('shop', 'collection') ? request('q') : '' }}" placeholder="Search your products" autocomplete="off" spellcheck="false" aria-label="Search products"
                           role="combobox" aria-autocomplete="list" aria-controls="search-results" x-bind:aria-expanded="searchExpanded"
                           data-search-input x-on:focus="openSearch" x-on:input="searchInput" x-on:keydown="searchKey">
                    <span class="hs-spin" x-show="searching" style="display:none"><span class="spinner"></span></span>
                    <button type="submit" class="hs-btn" aria-label="Search">{!! icon('search') !!}</button>
                </form>

                <div class="search-drop" x-show="searchOpen" style="display:none" role="dialog" aria-label="Search suggestions">
                    <div class="search-idle" x-show="idle">
                        <div class="si-block" data-recent-wrap style="display:none">
                            <div class="si-head"><span>Recent searches</span><button type="button" class="link-btn" data-recent-clear>Clear</button></div>
                            <div class="si-chips" data-recent></div>
                        </div>
                        @if ($searchPopular->isNotEmpty())
                            <div class="si-block">
                                <div class="si-head"><span>Popular right now</span></div>
                                <div class="si-chips">
                                    @foreach ($searchPopular as $t)
                                        <button type="button" class="chip" data-term="{{ $t }}">{!! icon('search') !!} {{ $t }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if ($searchTrending->isNotEmpty())
                            <div class="si-block">
                                <div class="si-head"><span>Trending products</span></div>
                                <div class="sr-grid">
                                    @foreach ($searchTrending as $p)
                                        <a href="{{ $p['url'] }}" class="sr-item">
                                            <img src="{{ $p['image'] }}" alt="" loading="lazy">
                                            <div><div class="sr-cat">{{ $p['category'] }}</div><div class="n">{{ $p['name'] }}</div><div class="p">{{ $p['price'] }}</div></div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="search-results" id="search-results" role="listbox" data-search-results x-show="hasTerm" style="display:none"></div>
                </div>
            </div>

            @if ($hotline)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $hotline) }}" class="sw-pill sw-hot">{!! icon('phone') !!} <span>{{ $hotline }}</span></a>
            @endif
            <a href="{{ $shopper ? route('account') : route('account.login') }}" class="sw-pill sw-acc">{!! icon('user') !!} <span>{{ $shopper ? \Illuminate\Support\Str::words($shopper->name, 1, '') : 'Sign in / Sign up' }}</span></a>
            <a href="{{ route('wishlist') }}" class="sw-icon" aria-label="Wishlist">
                {!! icon('heart') !!}
                <span class="count-badge" x-bind:class="wishBadgeClass" x-text="wishCount"></span>
            </a>
            <a href="{{ route('cart') }}" class="sw-pill sw-bag" x-on:click="openCart" aria-label="Shopping bag">
                <span class="cb-ico">{!! icon('cart') !!}<span class="count-badge {{ $cartCount ? '' : 'is-empty' }}" x-bind:class="cartBadgeClass" x-text="cartCount">{{ $cartCount }}</span></span>
                <strong x-text="cartTotal">{{ $cartTotal }}</strong>
            </a>
        </div>
    </div>

    <nav class="sw-nav" aria-label="Main">
        <div class="wrap sw-nav-row">
            <div class="allcats" x-data="megaMenu" x-on:mouseleave="close" x-on:keydown.escape="close">
                <button type="button" class="allcats-btn sw-shopcat" x-on:click="toggle" x-on:mouseenter="open" x-bind:aria-expanded="expanded">
                    {!! icon('menu') !!} <span>SHOP BY CATEGORY</span>
                </button>
                <div class="mega sw-cascade" x-show="isOpen" x-transition.opacity style="display:none">
                    <ul class="mega-list" role="menu">
                        @foreach ($navCategories as $c)
                            <li class="{{ $loop->first ? 'is-active' : '' }}" data-mega-item="{{ $c->id }}" data-src="{{ $c->children->isNotEmpty() ? route('menu.panel', [$c->slug, 'v' => 2]) : '' }}" x-on:mouseenter="hover" x-on:focusin="hover">
                                <a href="{{ route('collection', $c->slug) }}" role="menuitem">
                                    <span class="mi-ico">{!! icon($c->icon ?: 'bag') !!}</span>
                                    <span class="mi-name">{{ $c->name }}</span>
                                    @if ($c->children->isNotEmpty()){!! icon('chevron-right', 'icon mi-chev') !!}@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    {{-- Columns two and three load with AJAX for the hovered item (menuPanel in ShopController). --}}
                    <div class="cm-col" data-mega-body aria-live="polite"></div>
                    <div class="cm-col" data-mega-body3 aria-live="polite"></div>
                </div>
            </div>

            <div class="sw-nav-links">
                <a href="{{ route('shop', ['hot' => 1]) }}" class="ql-hot {{ request('hot') ? 'active' : '' }}">{!! icon('flame') !!} Hot Deals</a>
                <a href="{{ route('shop', ['sale' => 1]) }}" class="{{ request('sale') ? 'active' : '' }}">Offers</a>
                <a href="{{ route('shop', ['sort' => 'newest']) }}" class="{{ request('sort') === 'newest' ? 'active' : '' }}">New Arrivals</a>
                <a href="{{ route('shop', ['sort' => 'popular']) }}" class="{{ request('sort') === 'popular' ? 'active' : '' }}">Best Sellers</a>
                <a href="{{ route('wholesale') }}" class="{{ request()->is('wholesale') ? 'active' : '' }}">Wholesale</a>
                <a href="{{ route('page', 'about-us') }}" class="{{ request()->is('about-us') ? 'active' : '' }}">About Us</a>
            </div>
            <div class="sw-nav-right">
                <a href="{{ route('track') }}">{!! icon('package') !!} Track order</a>
                <a href="{{ route('contact') }}">{!! icon('headset') !!} Help line</a>
            </div>
        </div>
    </nav>
</header>

<main id="main">
    @yield('content')
</main>



<footer class="site-footer sw-footer">
    <div class="wrap sw-foot-grid">
        <div class="sw-foot-brand">
            @if (logo_url())
                <a href="{{ route('home') }}" class="sw-foot-logo">{!! brand_logo_html('', $siteName, 'loading="lazy"') !!}</a>
            @endif
            <p>{{ setting('site_tagline', 'Royal Choice. Everyday Value.') }}</p>
            @if ($v = setting('address'))<p>{{ $v }}</p>@endif
            @if ($hotline)<p><a href="tel:{{ preg_replace('/[^\d+]/', '', $hotline) }}">Hotline: {{ $hotline }}</a></p>@endif
            <div class="socials">
                @foreach (['facebook' => 'facebook', 'instagram' => 'instagram', 'youtube' => 'youtube', 'tiktok' => 'tiktok', 'linkedin' => 'linkedin'] as $key => $ico)
                    @if ($url = setting($key))
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="is-{{ $key }}" aria-label="{{ $key === 'linkedin' ? 'LinkedIn' : ($key === 'youtube' ? 'YouTube' : ($key === 'tiktok' ? 'TikTok' : ucfirst($key))) }}">{!! icon($ico) !!}</a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="f-col" x-data="footCol" x-bind:class="colClass">
            <h4><button type="button" class="f-toggle" x-on:click="toggle" x-bind:aria-expanded="expanded">Quick Links {!! icon('chevron-down') !!}</button></h4>
            <div class="footer-links">
                <a href="{{ route('shop') }}">Shop</a>
                <a href="{{ route('shop', ['sale' => 1]) }}">Offers</a>
                <a href="{{ route('wholesale') }}">Wholesale</a>
                <a href="{{ route('page', 'about-us') }}">About Us</a>
                <a href="{{ route('contact') }}">Contact Us</a>
                <a href="{{ route('track') }}">Track Order</a>
                <a href="{{ $shopper ? route('account') : route('account.login') }}">My Account</a>
                <a href="{{ route('wishlist') }}">Wishlist</a>
                <a href="{{ route('cart') }}">Cart</a>
            </div>
        </div>
        <div class="f-col" x-data="footCol" x-bind:class="colClass">
            <h4><button type="button" class="f-toggle" x-on:click="toggle" x-bind:aria-expanded="expanded">Categories {!! icon('chevron-down') !!}</button></h4>
            <div class="footer-links">
                @foreach ($navCategories->take(9) as $c)
                    <a href="{{ route('collection', $c->slug) }}">{{ $c->name }}</a>
                @endforeach
            </div>
        </div>
        <div class="f-col" x-data="footCol" x-bind:class="colClass">
            <h4><button type="button" class="f-toggle" x-on:click="toggle" x-bind:aria-expanded="expanded">Help {!! icon('chevron-down') !!}</button></h4>
            <div class="footer-links">
                <a href="{{ route('page', 'delivery-policy') }}">Delivery Policy</a>
                <a href="{{ route('page', 'return-policy') }}">Return and Refund</a>
                <a href="{{ route('page', 'privacy-policy') }}">Privacy Policy</a>
                <a href="{{ route('page', 'terms-and-conditions') }}">Terms and Conditions</a>
                <a href="{{ route('returns') }}">Return or Exchange</a>
                <a href="{{ route('faq') }}">FAQ</a>
                @if ($hasStores)<a href="{{ route('stores') }}">Our Outlets</a>@endif
            </div>
            <div class="sw-foot-contact">
                @if ($v = setting('email'))<a href="mailto:{{ $v }}">{{ $v }}</a>@endif
                @if ($v = setting('facebook'))<a href="{{ $v }}" target="_blank" rel="noopener">Facebook</a>@endif
            </div>
        </div>
    </div>
    @php
        $payLogos = array_filter([
            'bkash' => setting('bkash_enabled') === '1' ? ['bkash.png', 'bKash'] : null,
            'nagad' => setting('nagad_enabled') === '1' ? ['nagad.png', 'Nagad'] : null,
            'rocket' => setting('pay_show_rocket') === '1' ? ['rocket.png', 'Rocket'] : null,
            'visa' => setting('pay_show_cards') === '1' ? ['visa.svg', 'Visa'] : null,
            'mastercard' => setting('pay_show_cards') === '1' ? ['mastercard.svg', 'Mastercard'] : null,
        ]);
    @endphp
    <div class="wrap sw-foot-bottom">
        <span>&copy; {{ now()->year }} {{ $siteName }}. Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        <div class="pay-logos" aria-label="Payment methods we accept">
            <span class="pay-chip pay-cod">{!! icon('cash') !!} Cash on delivery</span>
            @foreach ($payLogos as $key => [$file, $label])
                <span class="pay-chip"><img src="{{ asset('assets/pay/'.$file) }}" alt="{{ $label }}" height="20"></span>
            @endforeach
        </div>
    </div>
</footer>

<button type="button" class="float-cart" x-on:click="openCart" aria-label="Open cart">
    <span class="fc-top">{!! icon('bag') !!}<span x-text="cartItemsLabel">{{ $cartCount }} {{ $cartCount === 1 ? 'Item' : 'Items' }}</span></span>
    <span class="fc-total" x-text="cartTotal">{{ $cartTotal }}</span>
</button>

@if ($wa = setting('whatsapp'))
    <a class="wa-float" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" target="_blank" rel="noopener" aria-label="Order on WhatsApp">{!! icon('whatsapp') !!}</a>
@endif

<div class="overlay" x-show="overlayOn" x-on:click="closeAll" x-transition.opacity style="display:none"></div>

{{-- Mobile menu --}}
<aside class="drawer left" x-bind:class="navClass" aria-label="Menu">
    <div class="drawer-head">
        @if (logo_url()){!! brand_logo_html('drawer-logo', $siteName) !!}@else<h3>Menu</h3>@endif
        <button class="icon-btn" type="button" x-on:click="closeAll" aria-label="Close menu">{!! icon('x') !!}</button>
    </div>
    <div class="drawer-body mobile-nav">
        <div class="mn-quick">
            <a href="{{ route('shop', ['hot' => 1]) }}">{!! icon('flame') !!} Hot deals</a>
            <a href="{{ route('shop', ['sale' => 1]) }}">{!! icon('percent') !!} Offers</a>
            <a href="{{ route('track') }}">{!! icon('package') !!} Track order</a>
            <a href="{{ $shopper ? route('account') : route('account.login') }}">{!! icon('user') !!} {{ $shopper ? 'Account' : 'Sign in' }}</a>
        </div>
        <p class="mn-title">Categories</p>
        @foreach ($navCategories as $c)
            @if ($c->children->isNotEmpty())
                <details class="mn-cat">
                    <summary><span class="mi-ico">{!! icon($c->icon ?: 'bag') !!}</span>{{ $c->name }} {!! icon('chevron-down', 'icon mn-chev') !!}</summary>
                    <div class="mn-subs">
                        <a href="{{ route('collection', $c->slug) }}">All {{ $c->name }}</a>
                        @foreach ($c->children as $s)
                            <a href="{{ route('collection', $s->slug) }}">{{ $s->name }}</a>
                        @endforeach
                    </div>
                </details>
            @else
                <a class="mn-cat-link" href="{{ route('collection', $c->slug) }}"><span class="mi-ico">{!! icon($c->icon ?: 'bag') !!}</span>{{ $c->name }}</a>
            @endif
        @endforeach
        <p class="mn-title">Help</p>
        <a class="mn-cat-link" href="{{ route('wishlist') }}">{!! icon('heart') !!} Wishlist</a>
        <a class="mn-cat-link" href="{{ route('faq') }}">{!! icon('headset') !!} FAQ</a>
        <a class="mn-cat-link" href="{{ route('contact') }}">{!! icon('mail') !!} Contact us</a>
        @if ($hotline)<a class="mn-cat-link" href="tel:{{ preg_replace('/[^\d+]/', '', $hotline) }}">{!! icon('phone') !!} Call {{ $hotline }}</a>@endif
    </div>
</aside>

{{-- Cart drawer (filled by AJAX) --}}
<aside class="drawer" x-bind:class="cartClass" aria-label="Cart">
    <div class="drawer-head cd-head">
        <h3>Shopping Cart</h3>
        <button class="cd-close" type="button" x-on:click="closeAll" aria-label="Close cart">Close {!! icon('arrow-right') !!}</button>
    </div>
    <div class="drawer-content" data-cart-body x-on:click="cartAction" x-on:change="cartQty" x-on:keydown="cartQtyKey"></div>
</aside>

{{-- Quick view --}}
<div class="modal" x-show="quickOpen" x-on:click.self="closeAll" style="display:none" role="dialog" aria-modal="true" aria-label="Quick view">
    <div class="modal-box modal-lg">
        <button class="icon-btn modal-x" type="button" x-on:click="closeAll" aria-label="Close">{!! icon('x') !!}</button>
        <div data-quick-body></div>
    </div>
</div>

{{-- Phone bottom bar --}}
<nav class="bottom-nav" aria-label="Quick links">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{!! icon('home') !!}<span>Home</span></a>
    <button type="button" x-on:click="openNav">{!! icon('grid') !!}<span>Categories</span></button>
    <a href="{{ route('shop', ['hot' => 1]) }}" class="{{ request('hot') ? 'active' : '' }}">{!! icon('flame') !!}<span>Deals</span></a>
    <a href="{{ route('cart') }}" x-on:click="openCart" class="{{ request()->routeIs('cart') ? 'active' : '' }}">{!! icon('cart') !!}<span>Cart</span><b class="bn-badge {{ $cartCount ? '' : 'is-empty' }}" x-bind:class="cartBadgeClass" x-text="cartCount">{{ $cartCount }}</b></a>
    <a href="{{ $shopper ? route('account') : route('account.login') }}" class="{{ request()->routeIs('account*') ? 'active' : '' }}">{!! icon('user') !!}<span>Account</span></a>
</nav>

<div class="toast" x-bind:class="toastClass" role="status" aria-live="polite"><span x-text="toastMsg"></span></div>

<script nonce="{{ $cspNonce ?? '' }}">
    window.EE = {
        csrf: @json(csrf_token()),
        cartCount: {{ (int) $cartCount }},
        cartTotal: @json($cartTotal),
        mark: @json(brand_logo_html('sb-loader-logo')),
        routes: {
            add: @json(route('cart.add')),
            update: @json(route('cart.update')),
            remove: @json(route('cart.remove')),
            drawer: @json(route('cart.drawer')),
            suggest: @json(route('search.suggest')),
            ids: @json(route('products.ids')),
        },
        flash: @json(session('success')),
        flashError: @json(session('error')),
    };
</script>
<script src="{{ asset('assets/site/ui.js') }}?v={{ filemtime(public_path('assets/site/ui.js')) }}" defer></script>
<script src="{{ asset('assets/vendor/alpine-csp.min.js') }}?v=3.17.4" defer></script>
@stack('scripts')
</body>
</html>
