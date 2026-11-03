{{-- Removable tags for the filters in use. Values are read by ui.js (data-unset). --}}
@php
    $tags = [];
    if (request('q')) { $tags[] = ['q', 'Search: '.request('q')]; }
    if (request('brand')) { $tags[] = ['brand', 'Brand: '.request('brand')]; }
    if (request('min') || request('max')) {
        $tags[] = ['min,max', money(request('min') ?: 0).' to '.(request('max') ? money(request('max')) : 'any')];
    }
    if (request()->boolean('in_stock')) { $tags[] = ['in_stock', 'In stock']; }
    if (request()->boolean('sale')) { $tags[] = ['sale', 'On offer']; }
    if (request()->boolean('hot')) { $tags[] = ['hot', 'Hot deals']; }
@endphp
@if ($tags)
    <div class="active-filters">
        @foreach ($tags as [$key, $label])
            <button type="button" class="af-tag" data-unset="{{ $key }}">{{ $label }} <span aria-hidden="true">&times;</span><span class="sr-only">Remove filter</span></button>
        @endforeach
        <button type="button" class="af-clear" data-unset="all">Clear all</button>
    </div>
@endif
