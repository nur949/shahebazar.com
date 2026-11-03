<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin access: the user needs admin access at all, then a permission in the
 * module that owns the route's section (super admins bypass).
 */
class AdminMiddleware
{
    /** Generic resource screens (admin/r/{resource}) and the module each belongs to. */
    public const RESOURCE_MODULES = [
        'products' => 'products',
        'categories' => 'categories',
        'coupons' => 'coupons',
        'reviews' => 'reviews',
        'sliders' => 'sliders',
        'banners' => 'sliders',
        'customers' => 'customers',
        'return-requests' => 'customers',
        'stock-alerts' => 'customers',
        'subscribers' => 'customers',
        'testimonials' => 'storefront',
        'store-locations' => 'storefront',
        'faqs' => 'storefront',
        'pages' => 'settings',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAdmin()) {
            auth()->logout();
            return redirect()->route('admin.login')->with('error', 'This account has no admin access.');
        }

        $section = $this->section($request);
        if ($section && ! $user->canSection($section)) {
            // Bare /admin without dashboard access: send staff to a section they can use.
            if ($section === 'dashboard') {
                return redirect()->to($user->defaultAdminUrl());
            }
            abort(403, 'You do not have permission to access this section.');
        }

        return $next($request);
    }

    protected function section(Request $request): ?string
    {
        $name = (string) $request->route()?->getName();
        if (! str_starts_with($name, 'admin.')) {
            return null;
        }
        $part = explode('.', $name)[1] ?? '';

        if ($part === 'resource') {
            return self::RESOURCE_MODULES[$request->route('resource')] ?? 'settings';
        }

        return match ($part) {
            'dashboard' => 'dashboard',
            'orders', 'courier' => 'orders',
            'incomplete' => 'incomplete',
            'product-images', 'editor' => 'products',
            'landing' => 'landing',
            'customers', 'product-customers' => 'customers',
            'messages' => 'messages',
            'mail' => 'mail',
            'users', 'roles', 'permissions' => 'users',
            'settings', 'blocks' => 'settings',
            'call-center' => 'callcenter',
            'reports' => 'reports',
            default => null, // login, logout, profile
        };
    }
}
