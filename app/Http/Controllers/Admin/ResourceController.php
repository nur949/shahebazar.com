<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductImage;
use App\Support\Uploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One controller for every resource declared in config/admin.php.
 */
class ResourceController extends Controller
{
    protected function resource(string $key): array
    {
        $res = config("admin.resources.$key");
        abort_unless($res, 404);
        return $res + ['key' => $key];
    }

    protected function newModel(array $res): Model
    {
        return new $res['model'];
    }

    public function index(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        $query = $this->newModel($res)->newQuery();

        foreach ($res['columns'] as $col) {
            if (($col['type'] ?? null) === 'relation') {
                $query->with($col['relation']);
            }
            if (($col['type'] ?? null) === 'count') {
                $query->withCount($col['relation']);
            }
        }

        if ($q = trim((string) $request->get('q'))) {
            $query->where(function ($w) use ($res, $q) {
                foreach ($res['search'] ?? [] as $field) {
                    $w->orWhere($field, 'like', "%{$q}%");
                }
            });
        }

        $filterOptions = null;
        if ($f = $res['filter'] ?? null) {
            $relModel = $res['fields'][$f]['model'];
            $fq = $relModel::orderBy($res['fields'][$f]['display']);
            if ($scope = $res['fields'][$f]['scope'] ?? null) {
                $scope[1] === null ? $fq->whereNull($scope[0]) : ($scope[1] === '!null' ? $fq->whereNotNull($scope[0]) : $fq->where($scope[0], $scope[1]));
            }
            $filterOptions = $fq->pluck($res['fields'][$f]['display'], 'id');
            if ($request->filled('filter')) {
                $query->where($f, $request->get('filter'));
            }
        }
        if ($fs = $res['filter_select'] ?? null) {
            $filterOptions = collect($fs[1]);
            if ($request->filled('filter')) {
                $query->where($fs[0], $request->get('filter'));
            }
        }

        [$orderCol, $orderDir] = $res['order'] ?? ['id', 'desc'];
        $query->orderBy($orderCol, $orderDir)->orderByDesc('id');

        if ($request->get('export') && ($res['export'] ?? false)) {
            return $this->export($res, $query->get());
        }

        $items = $query->paginate($res['per_page'] ?? 20)->withQueryString();

        return view('admin.resource.index', compact('res', 'items', 'filterOptions'));
    }

    public function create(string $resource)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res);
        foreach ($res['fields'] as $name => $field) {
            if (array_key_exists('default', $field)) {
                $item->{$name} = $field['default'];
            }
            if (! empty($field['default_now'])) {
                $item->{$name} = now();
            }
        }
        return view('admin.resource.form', compact('res', 'item'));
    }

    public function store(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res);
        $this->save($request, $res, $item);
        return redirect()->route('admin.resource.edit', [$resource, $item->id])
            ->with('success', $res['singular'].' created.');
    }

    public function edit(string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res)->findOrFail($id);
        return view('admin.resource.form', compact('res', 'item'));
    }

    public function update(Request $request, string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res)->findOrFail($id);
        $this->save($request, $res, $item);
        return back()->with('success', $res['singular'].' saved.');
    }

    public function destroy(string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->newModel($res)->findOrFail($id);
        if (($p = $res['protect_delete'] ?? null) && $item->{$p}) {
            return back()->with('error', 'This is a system page. Deactivate it instead of deleting.');
        }
        foreach ($res['fields'] as $name => $field) {
            if (in_array($field['type'], ['image', 'file'])) {
                Uploader::delete($item->{$name});
            }
        }
        if (isset($res['fields']['gallery'])) {
            foreach ($item->images as $img) {
                Uploader::delete($img->image);
            }
        }
        $item->delete();
        Cache::forget('site_settings');
        return redirect()->route('admin.resource.index', $resource)->with('success', $res['singular'].' deleted.');
    }

    public function toggle(Request $request, string $resource, int $id)
    {
        $res = $this->resource($resource);
        $field = $request->get('field', 'is_active');
        abort_unless(($res['fields'][$field]['type'] ?? null) === 'toggle', 422);
        $item = $this->newModel($res)->findOrFail($id);
        $item->{$field} = ! $item->{$field};
        $item->save();
        return response()->json(['value' => (bool) $item->{$field}]);
    }

    public function deleteImage(int $id)
    {
        $img = ProductImage::findOrFail($id);
        Uploader::delete($img->image);
        $img->delete();
        return response()->json(['ok' => true]);
    }

    protected function save(Request $request, array $res, Model $item): void
    {
        $rules = [];
        foreach ($res['fields'] as $name => $field) {
            $rule = $field['rules'] ?? 'nullable';
            if ($field['type'] === 'image' && ! str_contains($rule, 'image')) {
                $rule = str_replace('required_without:id', $item->exists ? 'nullable' : 'required', $rule).'|image|mimes:jpg,jpeg,png,gif,webp|max:8192';
                $rules[$name] = $rule;
                continue;
            }
            if ($field['type'] === 'file') {
                $rules[$name] = 'nullable|file|mimes:'.implode(',', Uploader::DOC_EXT).'|max:51200';
                continue;
            }
            if ($field['type'] === 'gallery') {
                $rules['gallery'] = 'nullable|array|max:20';
                $rules['gallery.*'] = 'image|mimes:jpg,jpeg,png,gif,webp|max:8192';
                continue;
            }
            if (in_array($field['type'], ['toggle', 'gallery', 'list', 'keyvalue'])) {
                continue;
            }
            if ($field['type'] === 'slug') {
                $rules[$name] = 'nullable|max:200|regex:/^[a-z0-9\-]*$/';
                continue;
            }
            if ($field['type'] === 'code_upper') {
                $request->merge([$name => strtoupper(trim((string) $request->input($name)))]);
                $rule .= '|unique:'.$item->getTable().','.$name.($item->exists ? ','.$item->id : '');
            }
            $rules[$name] = $rule;
        }
        $request->validate($rules);

        foreach ($res['fields'] as $name => $field) {
            if (($lock = $field['lock'] ?? null) && $item->exists && $item->{$lock}) {
                continue;
            }
            switch ($field['type']) {
                case 'toggle':
                    $item->{$name} = $request->boolean($name);
                    break;
                case 'image':
                case 'file':
                    if ($request->hasFile($name)) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = Uploader::store($request->file($name), $res['key']);
                    } elseif ($request->boolean("remove_$name") && ! str_contains($field['rules'] ?? '', 'required')) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = null;
                    }
                    break;
                case 'gallery':
                    break;
                case 'list':
                    $lines = preg_split('/\r\n|\r|\n/', (string) $request->input($name));
                    $item->{$name} = array_values(array_filter(array_map(fn ($l) => clean_dashes(trim($l)), $lines), 'strlen'));
                    break;
                case 'keyvalue':
                    $keys = $request->input("{$name}_keys", []);
                    $vals = $request->input("{$name}_values", []);
                    $pairs = [];
                    foreach ($keys as $i => $k) {
                        if (trim((string) $k) !== '') {
                            $pairs[] = ['label' => clean_dashes(trim($k)), 'value' => clean_dashes(trim((string) ($vals[$i] ?? '')))];
                        }
                    }
                    $item->{$name} = $pairs;
                    break;
                case 'slug':
                    $slug = Str::slug($request->input($name) ?: $request->input($field['source']));
                    $item->{$name} = $this->uniqueSlug($item, $name, $slug ?: Str::random(6));
                    break;
                case 'belongs':
                    $val = $request->input($name) ?: null;
                    if (! empty($field['self']) && $item->exists && (int) $val === $item->id) {
                        $val = null;
                    }
                    $item->{$name} = $val;
                    break;
                case 'number':
                    $item->{$name} = $request->input($name) === null ? ($field['default'] ?? 0) : (int) $request->input($name);
                    break;
                case 'money':
                    $item->{$name} = $request->filled($name) ? round((float) $request->input($name), 2) : null;
                    break;
                case 'code_upper':
                    $item->{$name} = strtoupper(trim((string) $request->input($name)));
                    break;
                case 'richtext':
                    $item->{$name} = $request->filled($name) ? \App\Support\Sanitizer::html(clean_dashes($request->input($name))) : null;
                    break;
                case 'url':
                    $url = trim((string) $request->input($name));
                    $item->{$name} = preg_match('#^https?://#i', $url) ? $url : null;
                    break;
                case 'textarea':
                case 'text':
                    $item->{$name} = $request->filled($name) ? clean_dashes($request->input($name)) : null;
                    break;
                default:
                    $item->{$name} = $request->input($name);
            }
        }

        $item->save();

        if (isset($res['fields']['gallery']) && $request->hasFile('gallery')) {
            $max = (int) $item->images()->max('sort_order');
            foreach ((array) $request->file('gallery') as $file) {
                if ($file && $file->isValid() && str_starts_with((string) $file->getMimeType(), 'image/')) {
                    $item->images()->create(['image' => Uploader::store($file, $res['key']), 'sort_order' => ++$max]);
                }
            }
        }

        Cache::forget('site_settings');
    }

    protected function uniqueSlug(Model $item, string $column, string $slug): string
    {
        $base = $slug;
        $i = 2;
        while ($item->newQuery()->where($column, $slug)->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }

    protected function export(array $res, $rows)
    {
        $cols = array_keys($res['columns']);
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $cols);
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($c) => \App\Support\Sanitizer::csvCell((string) $row->{$c}), $cols));
        }
        rewind($out);
        $csv = stream_get_contents($out);
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$res['key'].'-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
