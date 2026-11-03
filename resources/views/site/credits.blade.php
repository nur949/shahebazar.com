@extends('layouts.site')
@section('title', 'Photo credits')

@section('content')
<section class="page-hero">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>Photo credits</span></nav>
        <h1>Photo credits</h1>
        <p>Some photos on this site are free licensed images used with thanks to their creators.</p>
    </div>
</section>
<section class="section-sm">
    <div class="wrap">
        <div class="prose">
            @if ($credits->isEmpty())
                <p>All photos on this site belong to {{ setting('site_name', 'Shahe Bazar') }}.</p>
            @else
                <ul>
                    @foreach ($credits as $key => $c)
                        <li>
                            <strong>{{ \Illuminate\Support\Str::headline(basename($key)) }}</strong>:
                            @if (! empty($c['page']))<a href="{{ $c['page'] }}" target="_blank" rel="noopener nofollow">{{ $c['title'] ?? 'source' }}</a>@else{{ $c['title'] ?? 'Photo' }}@endif
                            @if (! empty($c['creator'])) by {{ \Illuminate\Support\Str::limit($c['creator'], 80) }}@endif,
                            {{ $c['license'] ?? 'free license' }}. Cropped and resized.
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
@endsection
