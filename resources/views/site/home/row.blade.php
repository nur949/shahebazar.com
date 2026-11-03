@php
    // One colour per category so neighbouring banners differ; all keep white text readable.
    $tones = ['green', 'red', 'blue', 'orange', 'purple', 'teal', 'brown'];
    $tone = $tones[$row->id % count($tones)];
    [$first, $rest] = array_pad(explode(' ', $row->name, 2), 2, '');
@endphp
<section class="sw-sec">
    <div class="wrap">
        <a href="{{ route('collection', $row->slug) }}" class="sw-catban tone-{{ $tone }}">
            <span class="sw-catban-title"><b>{{ $first }}</b> {{ $rest }}</span>
            <span class="sw-catban-more">View All {!! icon('arrow-right') !!}</span>
            @if ($row->image)<img src="{{ media($row->image) }}" alt="" loading="lazy" class="{{ str_ends_with($row->image, '.svg') ? '' : 'is-photo' }}">@endif
        </a>
        <div class="sw-carousel">
            @include('site.partials.product-slider', ['products' => $row->homeProducts])
        </div>
    </div>
</section>
