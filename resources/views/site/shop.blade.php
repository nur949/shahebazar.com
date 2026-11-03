@extends('layouts.site')
@section('title', $category?->meta_title ?: $title)
@section('description', $category ? ($category->meta_description ?: $category->description ?: $category->tagline) : setting('meta_description'))
@section('body_class', 'page-shop')

@section('content')
@include('site.partials.shop-hero')

<section class="section-sm shop-section" x-data="shopFilters" data-next="{{ $products->nextPageUrl() }}">
    <div class="wrap">
        @if ($banner)
            <div class="shop-banner">@include('site.partials.promo-tile', ['b' => $banner, 'wide' => true])</div>
        @endif

        @if ($subs->isNotEmpty())
            <div class="chip-row" data-chips>
                <a href="{{ route('collection', $top->slug) }}" data-collection="{{ $top->slug }}" class="chip {{ $category?->id === $top->id ? 'active' : '' }}">All {{ $top->name }}</a>
                @foreach ($subs as $s)
                    <a href="{{ route('collection', $s->slug) }}" data-collection="{{ $s->slug }}" class="chip {{ $category?->id === $s->id ? 'active' : '' }}">{{ $s->name }} <sup>{{ $s->sub_products_count }}</sup></a>
                @endforeach
            </div>
        @endif

        <div class="shop-layout">
            <aside class="filters" x-bind:class="filtersClass" aria-label="Filters">
                <div class="filter-close-row">
                    <h3>Filter</h3>
                    <button type="button" class="icon-btn" x-on:click="closeFilters" aria-label="Close filters">{!! icon('x') !!}</button>
                </div>

                <div class="filter-block">
                    <h4>Categories</h4>
                    <ul class="cat-filter" x-data="moreList" x-bind:class="listClass">
                        @foreach ($categories as $c)
                            <li class="{{ $loop->index >= 10 && $top?->id !== $c->id ? 'extra' : '' }}">
                                <a href="{{ route('collection', $c->slug) }}" class="{{ $top?->id === $c->id ? 'active' : '' }}">
                                    <span class="cf-ico">{!! icon($c->icon ?: 'bag') !!}</span>{{ $c->name }}<span class="cnt">{{ $c->products_count }}</span>
                                </a>
                            </li>
                        @endforeach
                        @if ($categories->count() > 10)
                            <li><button type="button" class="link-btn" x-on:click="toggle" x-text="label">Show more</button></li>
                        @endif
                    </ul>
                </div>

                @if ($brands->count() > 1)
                    <div class="filter-block">
                        <h4>Brand</h4>
                        <div class="brand-filter">
                            <a href="#" data-filter-link="brand" data-value="" class="{{ request('brand') ? '' : 'active' }}">Any brand</a>
                            @foreach ($brands as $b => $count)
                                <a href="#" data-filter-link="brand" data-value="{{ $b }}" class="{{ request('brand') === $b ? 'active' : '' }}">{{ $b }}<span class="cnt">{{ $count }}</span></a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="GET" action="{{ url()->current() }}" data-filter-form x-on:change="apply" x-on:input="priceInput" x-on:submit.prevent="apply">
                    <div class="filter-block">
                        <h4>Price</h4>
                        <div class="price-filter">
                            <input class="input sm" type="number" name="min" min="0" inputmode="numeric" placeholder="Min" value="{{ request('min') }}" aria-label="Minimum price">
                            <span class="muted">to</span>
                            <input class="input sm" type="number" name="max" min="0" inputmode="numeric" placeholder="Max" value="{{ request('max') }}" aria-label="Maximum price">
                        </div>
                    </div>
                    <div class="filter-block">
                        <h4>Show only</h4>
                        <label class="check"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> In stock</label>
                        <label class="check"><input type="checkbox" name="sale" value="1" @checked(request()->boolean('sale'))> On offer</label>
                        <label class="check"><input type="checkbox" name="hot" value="1" @checked(request()->boolean('hot'))> Hot deals</label>
                    </div>
                    <button type="button" class="btn btn-outline btn-block btn-sm" data-unset="all">Clear filters</button>
                </form>
            </aside>

            <div class="shop-main">
                <div class="shop-toolbar">
                    <button type="button" class="btn btn-outline btn-sm filter-open" x-on:click="openFilters">{!! icon('sliders') !!} Filter</button>
                    <span class="count" aria-live="polite" x-text="label">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                    <div class="toolbar-right">
                        <span class="spinner sm" x-show="loading" style="display:none" aria-hidden="true"></span>
                        <label class="sort-label" for="sort">Sort by</label>
                        <select id="sort" name="sort" class="select" x-on:change="sort">
                            @foreach ($sorts as $key => $label)
                                <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div data-active-filters>@include('site.partials.shop-active')</div>

                <div class="product-grid shop-grid" data-shop-grid x-bind:class="gridClass">
                    @include('site.partials.product-grid', ['products' => $products])
                </div>
                <div class="center-row" x-show="hasNext" @unless ($products->hasMorePages()) style="display:none" @endunless>
                    <div class="more-loader" x-show="loadingMore" style="display:none">@include('site.partials.loader')</div>
                    <button type="button" class="btn btn-outline" x-on:click="more" x-show="notLoadingMore">Load more products {!! icon('chevron-down', 'icon icon-end') !!}</button>
                </div>
                <div data-more-sentinel aria-hidden="true"></div>
                <noscript>{{ $products->links('site.partials.pagination') }}</noscript>
            </div>
        </div>
    </div>
</section>
@endsection
