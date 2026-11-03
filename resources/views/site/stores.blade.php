@extends('layouts.site')
@section('title', 'Store Locations')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Stores</span></nav>
        <h1>Store locations</h1>
        <p>Visit a {{ setting('site_name', 'Shahe Bazar') }} outlet near you.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        @if ($stores->isEmpty())
            <div class="empty-state">
                {!! icon('store') !!}
                <h3>Stores coming soon</h3>
                <p>Meanwhile, we deliver across Bangladesh with cash on delivery.</p>
                <a href="{{ route('shop') }}" class="btn">Shop online {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        @else
            @include('site.partials.store-grid', ['stores' => $stores])
        @endif
    </div>
</section>
@endsection
