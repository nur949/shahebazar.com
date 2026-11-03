@extends('layouts.site')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: $page->subtitle)
@section('og_image', media($page->image))
@section('body_class', 'page-doc')

@push('head')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
@endpush

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg', ['img' => media($page->image) ?: asset('uploads/brand/festival.jpg')])
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>{{ $page->title }}</span></nav>
        <h1>{{ $page->title }}</h1>
        @if ($page->subtitle)<p>{{ $page->subtitle }}</p>@endif
    </div>
</section>

<section class="section">
    <div class="wrap">
        {{-- A paragraph that is only bold text is a title line, so it gets the heading style. --}}
        <div class="prose">{!! preg_replace('#<p>\s*<strong>([^<]*)</strong>\s*</p>#u', '<p class="doc-title">$1</p>', $page->content) !!}</div>
        @if ($page->slug === 'wholesale')
            @include('site.partials.wholesale-form')
        @endif
        @if (in_array($page->slug, ['our-story', 'quality']))
            <div style="text-align:center;margin-top:48px">
                <a href="{{ route('shop') }}" class="btn">Start shopping {!! icon('arrow-right', 'icon icon-end') !!}</a>
            </div>
        @endif
    </div>
</section>
@endsection
