<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    /** Flatten a group's fields, including section-based groups. */
    protected function fields(array $group): array
    {
        if (isset($group['fields'])) {
            return $group['fields'];
        }
        return collect($group['sections'] ?? [])->flatMap(fn ($s) => $s['fields'])->all();
    }

    public function edit(string $group = 'general')
    {
        $groups = config('settings');
        abort_unless(isset($groups[$group]), 404);
        return view('admin.settings', [
            'groups' => $groups,
            'current' => $group,
            'group' => $groups[$group],
            'values' => Setting::pluck('value', 'key'),
        ]);
    }

    public function update(Request $request, string $group)
    {
        $groups = config('settings');
        abort_unless(isset($groups[$group]), 404);
        $fields = $this->fields($groups[$group]);

        $rules = [];
        foreach ($fields as $key => $f) {
            $rules[$key] = match ($f['type']) {
                'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:8192',
                'email' => 'nullable|email',
                'url' => 'nullable|url:http,https',
                'code' => 'nullable|string|max:20000',
                'number' => 'nullable|numeric',
                default => 'nullable',
            };
        }
        $request->validate($rules);

        foreach ($fields as $key => $f) {
            $current = Setting::firstOrNew(['key' => $key]);
            switch ($f['type']) {
                case 'image':
                    if ($request->hasFile($key)) {
                        Uploader::delete($current->value);
                        $current->value = Uploader::store($request->file($key), 'settings');
                    } elseif ($request->boolean("remove_$key")) {
                        Uploader::delete($current->value);
                        $current->value = null;
                    } else {
                        continue 2;
                    }
                    break;
                case 'toggle':
                    $current->value = $request->boolean($key) ? '1' : '0';
                    break;
                case 'secret':
                    // API secrets: admins only; an empty box keeps the saved value.
                    if (! $request->user()?->is_admin) {
                        continue 2;
                    }
                    if ($request->boolean("remove_$key")) {
                        $current->value = null;
                    } elseif ($request->filled($key)) {
                        $current->value = trim((string) $request->input($key));
                    } else {
                        continue 2;
                    }
                    break;
                case 'code':
                    // Raw scripts can run on every page: only full administrators may change them.
                    if (! $request->user()?->is_admin) {
                        continue 2;
                    }
                    $current->value = $request->input($key);
                    break;
                case 'richtext':
                    $current->value = $request->filled($key) ? \App\Support\Sanitizer::html(clean_dashes((string) $request->input($key))) : null;
                    break;
                default:
                    $current->value = $request->filled($key) ? clean_dashes(trim((string) $request->input($key))) : null;
            }
            $current->save();
        }

        Cache::forget('site_settings');
        if ($group === 'courier') {
            Cache::flush(); // drop cached courier tokens and location lists
        }
        return back()->with('success', $groups[$group]['title'].' settings saved.');
    }
}
