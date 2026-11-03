@extends('layouts.site')
@section('title', $page->meta_title ?? 'Wholesale')
@section('description', $page->subtitle ?? 'Buy in bulk at wholesale prices')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg', ['img' => media($page?->image) ?: asset('uploads/brand/festival.jpg')])
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Wholesale</span></nav>
        <h1>{{ $page->title ?? 'Wholesale' }}</h1>
        <p>{{ $page->subtitle ?? 'Buy in bulk at wholesale prices. Each product has a minimum order quantity.' }}</p>
    </div>
</section>

<section class="section">
    <div class="wrap" x-data="wholesaleCart">
        <div data-ws-toast class="alert alert-ok" style="display:none"></div>

        <h2 class="title-md">Wholesale products</h2>
        @if ($products->isEmpty())
            <p class="muted">Wholesale products will appear here soon.</p>
        @else
            <div class="ws-grid">
                @foreach ($products as $p)
                    <div class="ws-card">
                        <div class="ws-media"><img src="{{ media($p->image) }}" alt="{{ $p->name }}" loading="lazy"></div>
                        <div class="ws-body">
                            <a href="{{ route('product', $p->slug) }}" class="ws-name">{{ $p->name }}</a>
                            <div class="ws-price">{{ money($p->wholesale_price) }} <span>/ unit</span></div>
                            <div class="ws-min">Minimum {{ $p->wholesale_min_qty }} units</div>
                            <form method="POST" action="{{ route('wholesale.cart.add') }}" class="ws-add" data-ws>
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $p->id }}">
                                <input type="number" name="qty" class="input" value="{{ $p->wholesale_min_qty }}" min="{{ $p->wholesale_min_qty }}" max="{{ max($p->stock, $p->wholesale_min_qty) }}" inputmode="numeric" aria-label="Quantity">
                                <button type="submit" class="btn">{!! icon('cart') !!} Add</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div id="wcart" class="ws-order" data-ws-cart>
            @include('site.partials.wholesale-cart')
        </div>

        @if ($page?->content)<div class="prose ws-intro">{!! $page->content !!}</div>@endif

        @if (setting('bank_show') && setting('bank_account_number'))
            <div class="ws-bank">
                <h3>{!! icon('building') !!} Pay to our bank account</h3>
                <dl>
                    @foreach (['bank_name' => 'Bank', 'bank_account_name' => 'Account name', 'bank_account_number' => 'Account number', 'bank_branch' => 'Branch', 'bank_routing' => 'Routing number'] as $key => $label)
                        @if (setting($key))<div><dt>{{ $label }}</dt><dd>{{ setting($key) }}</dd></div>@endif
                    @endforeach
                </dl>
                <p class="muted">Send the payment after we confirm your quote, then share the deposit slip with our team.</p>
            </div>
        @endif

        <div class="ws-quote">
            @include('site.partials.wholesale-form')
        </div>
    </div>
</section>
@endsection
