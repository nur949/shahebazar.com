@extends('layouts.site')
@section('body_class', 'page-home')

@section('content')
@php $slides = $sliders->filter(fn ($s) => $s->image)->values(); @endphp

{{-- Category list on the left; offer slider and category photos on the right (phones hide the list). --}}
<div class="wrap sw-home {{ $categories->isEmpty() ? 'no-side' : '' }}">
    @if ($categories->isNotEmpty())
        {{-- Hovering a category opens its subcategories beside the list, loaded with AJAX (megaMenu in ui.js). --}}
        <aside class="sw-side" aria-label="Categories" x-data="megaMenu" x-on:mouseleave="leave">
            <div class="sw-side-in">
                @foreach ($categories as $c)
                    <a href="{{ route('collection', $c->slug) }}" data-mega-item="{{ $c->id }}" data-src="{{ $c->children_count ? route('menu.panel', [$c->slug, 'v' => 2]) : '' }}" x-on:mouseenter="hover" x-on:focusin="hover">
                        <span class="sw-side-ico">{!! icon($c->icon ?: 'bag') !!}</span>
                        <span class="sw-side-name">{{ $c->name }}</span>
                        {!! icon('chevron-right', 'icon sw-side-chev') !!}
                    </a>
                @endforeach
            </div>
            <div class="sw-fly">
                <div class="cm-col" data-mega-body aria-live="polite"></div>
                <div class="cm-col" data-mega-body3 aria-live="polite"></div>
            </div>
        </aside>
    @endif

    <section class="sw-home-main">
        @if ($slides->isNotEmpty())
            <div class="hero-slider sw-hero {{ $slides->every(fn ($s) => $s->mobile_image) ? 'has-mobile' : '' }}" x-data="heroSlider" aria-roledescription="carousel" aria-label="Offers">
                @foreach ($slides as $s)
                    <a href="{{ $s->button_url ?: route('shop') }}" class="hero-slide {{ $loop->first ? 'is-active' : '' }}" aria-hidden="{{ $loop->first ? 'false' : 'true' }}" aria-label="{{ plain($s->title) }}" @unless ($loop->first) tabindex="-1" @endunless>
                        <picture>
                            <source media="(max-width: 900px)" srcset="{{ media($s->mobile_image ?: $s->image) }}">
                            <img src="{{ media($s->image) }}" alt="{{ plain($s->title) }}" @if (! $loop->first) loading="lazy" @endif fetchpriority="{{ $loop->first ? 'high' : 'low' }}" width="1600" height="640">
                        </picture>
                    </a>
                @endforeach
                @if ($slides->count() > 1)
                    <button type="button" class="sw-hero-arrow prev" x-on:click="prev" aria-label="Previous slide">{!! icon('chevron-left') !!}</button>
                    <button type="button" class="sw-hero-arrow next" x-on:click="next" aria-label="Next slide">{!! icon('chevron-right') !!}</button>
                    <div class="hs-controls">
                        <div class="hs-dots">
                            @foreach ($slides as $s)
                                <button type="button" class="{{ $loop->first ? 'is-active' : '' }}" data-dot="{{ $loop->index }}" aria-label="Go to slide {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
        @if (section_on('home_categories_show') && $categories->isNotEmpty())
            <div class="sw-feat" x-data="slider">
                <div class="sw-feat-track" data-track>
                    @foreach ($categories as $c)
                        @php
                            // A real category photo wins; product photos cover categories that still have line art.
                            $isArt = $c->image && str_ends_with($c->image, '.svg');
                            $photo = $c->image && ! $isArt ? $c->image : ($covers[$c->id] ?? $c->image);
                        @endphp
                        <a href="{{ route('collection', $c->slug) }}" class="sw-feat-item">
                            <span class="sw-photo {{ $photo && str_ends_with($photo, '.svg') ? 'is-art' : '' }}">
                                @if ($photo)
                                    <img src="{{ media($photo) }}" alt="" loading="lazy">
                                @endif
                            </span>
                            <strong>{{ $c->name }}</strong>
                        </a>
                    @endforeach
                </div>
                <button type="button" class="sw-arrow prev" x-on:click="prev" aria-label="Previous categories">{!! icon('chevron-left') !!}</button>
                <button type="button" class="sw-arrow next" x-on:click="next" aria-label="More categories">{!! icon('chevron-right') !!}</button>
            </div>
        @endif
    </section>
</div>


{{-- Everything below loads with AJAX as the shopper scrolls near it (see lazySection in ui.js). --}}
@foreach ($lazy as $key)
    <div class="lazy-sec" x-data="lazySection" data-src="{{ route('home.section', $key) }}" aria-busy="true">
        <div class="wrap">
            <div class="sk-head"><i></i><i></i></div>
            <div class="sk-row">@for ($i = 0; $i < 5; $i++)<div class="sk-card"><i></i><i></i><i></i></div>@endfor</div>
        </div>
    </div>
@endforeach
<noscript>
    <div class="wrap section-sm"><a href="{{ route('shop') }}" class="btn">Browse all products</a></div>
</noscript>

@if (section_on('home_newsletter_show'))
    <section class="sw-sec">
        <div class="wrap">
            <div class="news-box">
                <div>
                    <h2 class="title-md">{{ setting('newsletter_title', 'Get the weekly bazaar list') }}</h2>
                    <p>{{ setting('newsletter_text', 'Fresh arrivals, member prices and seasonal offers, once a week. No spam.') }}</p>
                </div>
                <form method="POST" action="{{ route('newsletter') }}" class="news-form" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass" data-toast="1">
                    @csrf
                    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input type="email" name="email" class="input" placeholder="Your email address" required aria-label="Email address">
                    <button class="btn" x-bind:class="btnClass">Subscribe</button>
                    <p class="form-err" x-show="hasError" x-text="error"></p>
                </form>
            </div>
        </div>
    </section>
@endif
@endsection
