@extends('admin.layout')
@section('title', ($item->exists ? 'Edit ' : 'Add ').strtolower($res['singular']))
@section('pretitle', $res['title'])
@section('actions')
    <a href="{{ route('admin.resource.index', $res['key']) }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back to list</a>
    @if ($item->exists && ($res['view_url'] ?? null) && $item->slug)
        <a href="{{ route($res['view_url'], $item->slug) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('eye') !!} View on site</a>
    @endif
@endsection

@php
    $main = collect($res['fields'])->filter(fn ($f) => empty($f['group']));
    $side = collect($res['fields'])->filter(fn ($f) => ! empty($f['group']))->groupBy(fn ($f) => $f['group'], true);
@endphp

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $item->exists ? route('admin.resource.update', [$res['key'], $item->id]) : route('admin.resource.store', $res['key']) }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="{{ $side->isNotEmpty() ? 'col-lg-8' : 'col-lg-9' }}">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        @foreach ($main as $name => $field)
                            <div class="col-md-{{ $field['col'] ?? 12 }}">
                                @include('admin.partials.field', [
                                    'name' => $name, 'field' => $field, 'value' => $item->{$name},
                                    'locked' => ($l = $field['lock'] ?? null) && $item->exists && $item->{$l},
                                ])
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if ($side->isNotEmpty())
            <div class="col-lg-4">
                @foreach ($side as $groupName => $fields)
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="form-section-title">{{ $groupName }}</div>
                            @foreach ($fields as $name => $field)
                                @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $name === 'gallery' ? null : $item->{$name}])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="sticky-actions mt-3">
        <div class="d-flex gap-2">
            <button class="btn btn-primary">{!! icon('check') !!} {{ $item->exists ? 'Save changes' : 'Create '.strtolower($res['singular']) }}</button>
            <a href="{{ route('admin.resource.index', $res['key']) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>
</form>
@endsection
