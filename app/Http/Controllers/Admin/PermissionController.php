<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        $module = $request->query('module');

        $permissions = Permission::when($module, fn ($q) => $q->where('module', $module))
            ->orderBy('module')->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.permissions.index', compact('permissions', 'module'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'module' => 'required|string|in:'.implode(',', Permission::MODULES),
        ]);

        $data['name'] = Str::slug($data['name']);

        if (Permission::where('name', $data['name'])->exists()) {
            return back()->with('error', 'Permission already exists.');
        }

        Permission::create($data);

        return back()->with('success', 'Permission created.');
    }

    public function update(Request $request, Permission $permission)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'module' => 'required|string|in:'.implode(',', Permission::MODULES),
        ]);

        $data['name'] = Str::slug($data['name']);
        $permission->update($data);

        return back()->with('success', 'Permission updated.');
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();

        return back()->with('success', 'Permission deleted.');
    }
}
