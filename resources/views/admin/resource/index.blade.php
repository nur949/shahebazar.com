@extends('admin.layout')
@section('title', $res['title'])
@section('actions')
    @if ($res['export'] ?? false)
        <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-outline-secondary">{!! icon('download') !!} Export CSV</a>
    @endif
    <a href="{{ route('admin.resource.create', $res['key']) }}" class="btn btn-primary">{!! icon('plus') !!} Add {{ strtolower($res['singular']) }}</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-3 align-items-center" method="GET">
            <div class="input-icon" style="min-width:260px">
                <span class="input-icon-addon">{!! icon('search') !!}</span>
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($res['title']) }}">
            </div>
            @if ($filterOptions && $filterOptions->count())
                <div class="filter-chips">
                    <a href="{{ request()->fullUrlWithQuery(['filter' => null, 'page' => null]) }}" class="btn {{ request('filter') ? '' : 'active' }}">All</a>
                    @foreach ($filterOptions as $val => $label)
                        <a href="{{ request()->fullUrlWithQuery(['filter' => $val, 'page' => null]) }}" class="btn {{ (string) request('filter') === (string) $val ? 'active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            @endif
            @if (request('q'))
                <a href="{{ route('admin.resource.index', $res['key']) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
            <tr>
                @foreach ($res['columns'] as $name => $col)
                    <th class="{{ in_array($col['type'] ?? '', ['image', 'toggle', 'icon']) ? 'w-1' : '' }}">{{ $col['label'] ?? '' }}</th>
                @endforeach
                <th class="w-1"></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    @foreach ($res['columns'] as $name => $col)
                        <td>
                            @switch($col['type'] ?? 'text')
                                @case('image')
                                    @if ($item->{$name})
                                        <img src="{{ media($item->{$name}) }}" class="thumb" alt="" loading="lazy">
                                    @else
                                        <span class="thumb thumb-empty">{!! icon('image') !!}</span>
                                    @endif
                                    @break
                                @case('toggle')
                                    <label class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" @checked($item->{$name}) data-toggle-url="{{ route('admin.resource.toggle', [$res['key'], $item->id]) }}" data-field="{{ $name }}">
                                    </label>
                                    @break
                                @case('relation')
                                    <span class="text-secondary">{{ $item->{$col['relation']}?->{$col['attribute']} ?? '-' }}</span>
                                    @break
                                @case('count')
                                    <span class="badge bg-secondary-lt">{{ $item->{$name} }}</span>
                                    @break
                                @case('badge')
                                    @if ($item->{$name})<span class="badge bg-green-lt">{{ str_replace('_', ' ', $item->{$name}) }}</span>@endif
                                    @break
                                @case('icon')
                                    <span class="text-green">{!! icon($item->{$name}) !!}</span>
                                    @break
                                @case('code')
                                    <code class="small">{{ $item->{$name} }}</code>
                                    @break
                                @case('money')
                                    <span class="text-nowrap">{{ $item->{$name} !== null ? money($item->{$name}) : '-' }}</span>
                                    @break
                                @case('stock')
                                    @php $s = (int) $item->{$name}; $low = (int) setting('low_stock_threshold', 5); @endphp
                                    <span class="badge {{ $s <= 0 ? 'bg-red-lt' : ($s <= $low ? 'bg-yellow-lt' : 'bg-green-lt') }}">{{ $s <= 0 ? 'Out' : $s }}</span>
                                    @break
                                @case('date')
                                    <span class="text-secondary small">{{ $item->{$name} ? dhaka_time($item->{$name}) : '-' }}</span>
                                    @break
                                @default
                                    @if ($loop->first || ($loop->index === 1 && ($res['columns'][array_key_first($res['columns'])]['type'] ?? '') === 'image'))
                                        <a href="{{ route('admin.resource.edit', [$res['key'], $item->id]) }}" class="fw-medium text-reset">{{ \Illuminate\Support\Str::limit($item->{$name}, 70) }}</a>
                                    @else
                                        {{ \Illuminate\Support\Str::limit($item->{$name}, 60) }}
                                    @endif
                            @endswitch
                        </td>
                    @endforeach
                    <td class="text-end text-nowrap">
                        <div class="btn-list flex-nowrap justify-content-end">
                            @if (($res['view_url'] ?? null) && $item->slug)
                                <a href="{{ route($res['view_url'], $item->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="View on site">{!! icon('eye') !!}</a>
                            @endif
                            <a href="{{ route('admin.resource.edit', [$res['key'], $item->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @unless (($p = $res['protect_delete'] ?? null) && $item->{$p})
                                <form method="POST" action="{{ route('admin.resource.destroy', [$res['key'], $item->id]) }}" data-confirm="Delete this {{ strtolower($res['singular']) }}? This cannot be undone.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete">{!! icon('trash') !!}</button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($res['columns']) + 1 }}" class="text-center text-secondary py-5">
                        Nothing here yet. <a href="{{ route('admin.resource.create', $res['key']) }}">Add the first {{ strtolower($res['singular']) }}</a>.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="card-footer d-flex align-items-center">
            <p class="m-0 text-secondary">Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }}</p>
            <div class="ms-auto">{{ $items->links() }}</div>
        </div>
    @endif
</div>
@endsection
