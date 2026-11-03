@php
    /** @var string $name @var array $field @var mixed $value @var bool $locked */
    $type = $field['type'];
    $id = 'f_'.$name;
    $locked = $locked ?? false;
    $value = old($name, $value);
@endphp
<div class="mb-3">
    @if ($type === 'toggle')
        <label class="form-check form-switch">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="{{ $id }}" @checked($value)>
            <span class="form-check-label">{{ $field['label'] }}</span>
        </label>
    @else
        <label class="form-label" for="{{ $id }}">{{ $field['label'] }}@if (str_contains($field['rules'] ?? '', 'required'))<span class="text-danger"> *</span>@endif</label>

        @switch($type)
            @case('textarea')
            @case('code')
                <textarea class="form-control {{ $type === 'code' ? 'font-monospace small' : '' }}" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}">{{ $value }}</textarea>
                @break

            @case('richtext')
                <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}">
                <div data-richtext="{{ $id }}"></div>
                @break

            @case('money')
                <div class="input-group">
                    <span class="input-group-text">{{ setting('currency_symbol', 'Tk') }}</span>
                    <input type="number" step="0.01" min="0" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value !== null && $value !== '' ? (float) $value : '' }}">
                </div>
                @break

            @case('code_upper')
                <input type="text" class="form-control text-uppercase font-monospace" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('number')
                <input type="number" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('secret')
                {{-- Never echo stored secrets back into the page. --}}
                <input type="password" class="form-control" id="{{ $id }}" name="{{ $name }}" value="" autocomplete="new-password"
                       placeholder="{{ $value ? 'Saved. Leave empty to keep it.' : 'Not set' }}">
                @if ($value)
                    <label class="form-check mt-1 small"><input class="form-check-input" type="checkbox" name="remove_{{ $name }}" value="1"> <span class="form-check-label">Clear the saved value</span></label>
                @endif
                @break

            @case('email')
            @case('url')
                <input type="{{ $type }}" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('datetime')
                <input type="datetime-local" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '' }}">
                @break

            @case('slug')
                <div class="input-group">
                    <span class="input-group-text text-secondary small">/</span>
                    <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-slug-source="{{ $field['source'] }}" @readonly($locked) placeholder="Generated automatically">
                </div>
                @break

            @case('select')
                <select class="form-select" id="{{ $id }}" name="{{ $name }}" @disabled($locked)>
                    @foreach ($field['options'] as $val => $label)
                        <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
                    @endforeach
                </select>
                @break

            @case('belongs')
                @php
                    $q = $field['model']::query()->orderBy($field['display']);
                    if (! empty($field['scope'])) {
                        // ['parent_id', null] keeps top-level rows, ['parent_id', '!null'] keeps children.
                        [$sc, $sv] = $field['scope'];
                        $sv === null ? $q->whereNull($sc) : ($sv === '!null' ? $q->whereNotNull($sc) : $q->where($sc, $sv));
                    }
                    if (! empty($field['self']) && isset($item) && $item->exists) { $q->where('id', '!=', $item->id); }
                    $groupBy = $field['group_by'] ?? null;
                    $opts = $groupBy
                        ? $q->with($groupBy)->get()->groupBy(fn ($r) => $r->{$groupBy}?->{$field['display']} ?? 'Other')->sortKeys()
                        : $q->pluck($field['display'], 'id');
                @endphp
                <select class="form-select" id="{{ $id }}" name="{{ $name }}">
                    <option value="">None</option>
                    @if ($groupBy)
                        @foreach ($opts as $groupLabel => $rows)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($rows as $row)
                                    <option value="{{ $row->id }}" @selected((string) $value === (string) $row->id)>{{ $row->{$field['display']} }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    @else
                        @foreach ($opts as $val => $label)
                            <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
                        @endforeach
                    @endif
                </select>
                @break

            @case('icon')
                <div class="icon-picker">
                    <input type="radio" name="{{ $name }}" value="" id="{{ $id }}_none" @checked(! $value)>
                    <label for="{{ $id }}_none" title="None" class="small text-secondary">None</label>
                    @foreach (\App\Support\Icon::options() as $key => $label)
                        <input type="radio" name="{{ $name }}" value="{{ $key }}" id="{{ $id }}_{{ $key }}" @checked($value === $key)>
                        <label for="{{ $id }}_{{ $key }}" title="{{ $label }}">{!! icon($key) !!}</label>
                    @endforeach
                </div>
                @break

            @case('image')
                <div class="image-field">
                    <img src="{{ media($value) }}" id="{{ $id }}_preview" class="preview {{ $value ? '' : 'd-none' }}" alt="">
                    <div class="flex-fill">
                        <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="image/*" data-preview="{{ $id }}_preview">
                        @if ($value && ! str_contains($field['rules'] ?? '', 'required'))
                            <label class="form-check mt-2 mb-0">
                                <input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1">
                                <span class="form-check-label small text-secondary">Remove current image</span>
                            </label>
                        @endif
                    </div>
                </div>
                @break

            @case('file')
                <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="{{ $field['accept'] ?? '' }}">
                @if ($value)
                    <div class="d-flex gap-3 align-items-center mt-2 small">
                        <a href="{{ media($value) }}" target="_blank" rel="noopener">{!! icon('file-text') !!} {{ basename($value) }}</a>
                        <label class="form-check m-0"><input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1"><span class="form-check-label text-secondary">Remove</span></label>
                    </div>
                @endif
                @break

            @case('list')
                <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 5 }}">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
                @break

            @case('keyvalue')
                @php $pairs = is_array($value) ? $value : []; if (! $pairs) { $pairs = [['label' => '', 'value' => '']]; } @endphp
                <div data-kv="{{ $name }}" data-kv-key="{{ $field['key_label'] ?? 'Label' }}" data-kv-value="{{ $field['value_label'] ?? 'Value' }}">
                    <div data-kv-rows>
                        @foreach ($pairs as $pair)
                            <div class="kv-row">
                                <input class="form-control" name="{{ $name }}_keys[]" value="{{ $pair['label'] ?? '' }}" placeholder="{{ $field['key_label'] ?? 'Label' }}">
                                <input class="form-control" name="{{ $name }}_values[]" value="{{ $pair['value'] ?? '' }}" placeholder="{{ $field['value_label'] ?? 'Value' }}">
                                <button type="button" class="btn btn-outline-danger btn-icon" data-kv-remove aria-label="Remove">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-kv-add>{!! icon('plus') !!} Add row</button>
                </div>
                @break

            @case('gallery')
                @if (isset($item) && $item->exists && $item->images->count())
                    <div class="gallery-grid mb-2">
                        @foreach ($item->images as $img)
                            <div class="g-item">
                                <img src="{{ media($img->image) }}" alt="">
                                <button type="button" class="btn btn-sm btn-danger btn-icon g-del" data-gallery-delete="{{ route('admin.product-images.destroy', $img->id) }}" aria-label="Remove">&times;</button>
                            </div>
                        @endforeach
                    </div>
                @endif
                <input type="file" class="form-control" name="gallery[]" accept="image/*" multiple>
                @break

            @default
                <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @readonly($locked)>
        @endswitch
    @endif

    @if (! empty($field['help']))
        <div class="form-hint">{{ $field['help'] }}</div>
    @endif
</div>
