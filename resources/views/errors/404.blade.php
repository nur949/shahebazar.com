@extends('layouts.site')
@section('title', 'Page not found')

@section('content')
<section class="section">
    <div class="wrap">
        <div class="empty-state">
            <span class="eyebrow">Error 404</span>
            <h1 class="title-lg" style="color:var(--text)">This page has gone off the map</h1>
            <p>The page you are looking for may have moved or no longer exists.</p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px">
                <a href="{{ route('home') }}" class="btn btn-outline">Back to home</a>
                <a href="{{ route('shop') }}" class="btn">Continue shopping {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        </div>
    </div>
</section>
@endsection
