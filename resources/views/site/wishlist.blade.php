@extends('layouts.site')
@section('title', 'Wishlist')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Wishlist</span></nav>
        <h1>Your wishlist</h1>
        <p>Products you saved on this device. Tap the heart on any product to add or remove it.</p>
    </div>
</section>

<section class="section" x-data="productList" data-source="wishlist" data-limit="60">
    <div class="wrap">
        <div class="qv-loading" x-show="loading"><span class="spinner"></span></div>
        <div class="empty-state" x-show="showEmpty" style="display:none">
            {!! icon('heart') !!}
            <h3>Nothing saved yet</h3>
            <p>Tap the heart on any product to keep it here.</p>
            <a href="{{ route('shop') }}" class="btn">Browse products {!! icon('arrow-right', 'icon icon-end') !!}</a>
        </div>
        <div class="product-grid" data-list-grid></div>
    </div>
</section>
@endsection
