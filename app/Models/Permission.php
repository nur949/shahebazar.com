<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $guarded = [];

    /** Admin sections. A role sees a section when it holds any permission in that module. */
    public const MODULES = [
        'dashboard', 'orders', 'incomplete', 'callcenter', 'products', 'categories', 'reviews',
        'landing', 'sliders', 'coupons', 'customers', 'storefront', 'messages', 'mail', 'users', 'settings', 'reports',
    ];

    /** Default permissions created by the seeder: name => module. */
    public const DEFAULTS = [
        'dashboard-view' => 'dashboard',
        'orders-view' => 'orders',
        'orders-status-change' => 'orders',
        'orders-invoice-print' => 'orders',
        'orders-courier-send' => 'orders',
        'orders-delete' => 'orders',
        'incomplete-view' => 'incomplete',
        'callcenter-view' => 'callcenter',
        'callcenter-assign' => 'callcenter',
        'products-manage' => 'products',
        'categories-manage' => 'categories',
        'reviews-manage' => 'reviews',
        'landing-manage' => 'landing',
        'sliders-manage' => 'sliders',
        'coupons-manage' => 'coupons',
        'customers-view' => 'customers',
        'storefront-manage' => 'storefront',
        'messages-view' => 'messages',
        'mail-manage' => 'mail',
        'users-manage' => 'users',
        'settings-manage' => 'settings',
        'reports-view' => 'reports',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
