<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'avatar', 'is_admin', 'role_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /** Section access: super admins see everything; staff need a permission in that module. */
    public function canSection(string $module): bool
    {
        if ($this->is_admin) {
            return true;
        }
        return $this->role ? $this->role->hasModule($module) : false;
    }

    public function canAccessAdmin(): bool
    {
        return $this->is_admin || $this->role_id !== null;
    }

    /** Single action check (delete, print, status change). Super admins pass. */
    public function hasPerm(string $name): bool
    {
        return $this->is_admin || ($this->role && $this->role->hasPermission($name));
    }

    /** Call agents without assign rights only work the orders assigned to them. */
    public function isScopedCallAgent(): bool
    {
        return ! $this->is_admin
            && $this->role
            && $this->role->hasModule('callcenter')
            && ! $this->role->hasPermission('callcenter-assign');
    }

    /** URL of the first section a staff user can open (for people without dashboard access). */
    public function defaultAdminUrl(): string
    {
        $priority = [
            'orders' => ['admin.orders.index'],
            'callcenter' => ['admin.call-center.index'],
            'incomplete' => ['admin.incomplete.index'],
            'products' => ['admin.resource.index', 'products'],
            'categories' => ['admin.resource.index', 'categories'],
            'reviews' => ['admin.resource.index', 'reviews'],
            'landing' => ['admin.landing.index'],
            'sliders' => ['admin.resource.index', 'sliders'],
            'coupons' => ['admin.resource.index', 'coupons'],
            'customers' => ['admin.resource.index', 'customers'],
            'storefront' => ['admin.resource.index', 'testimonials'],
            'messages' => ['admin.messages.index'],
            'mail' => ['admin.mail.home'],
            'reports' => ['admin.reports'],
            'users' => ['admin.users.index'],
            'settings' => ['admin.settings'],
        ];
        foreach ($priority as $module => $route) {
            if ($this->canSection($module)) {
                return route($route[0], $route[1] ?? []);
            }
        }
        return route('admin.login');
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->is_admin ? 'Super Admin' : ($this->role->name ?? 'Staff');
    }
}
