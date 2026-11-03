<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Default admin permissions and two starter roles. Safe to run again:
 * existing permissions and roles are kept, missing ones are added.
 */
class AdminRbacSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permission::DEFAULTS as $name => $module) {
            Permission::firstOrCreate(['name' => $name], ['module' => $module]);
        }
        $all = Permission::pluck('id', 'name');

        $roles = [
            // Runs the shop day to day: everything except staff accounts and site settings.
            'Manager' => $all->except(['users-manage', 'settings-manage'])->values()->all(),
            // Works the orders assigned to them: calls, notes, status, invoices.
            'Call Agent' => $all->only(['orders-view', 'orders-status-change', 'orders-invoice-print', 'callcenter-view'])->values()->all(),
        ];
        foreach ($roles as $name => $ids) {
            $role = Role::firstOrCreate(['name' => $name]);
            if ($role->wasRecentlyCreated) {
                $role->permissions()->sync($ids);
            }
        }
    }
}
