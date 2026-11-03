<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'Dashboard') | {{ setting('site_name', config('app.name')) }} Admin</title>
@if ($favicon = brand_favicon())
<link rel="icon" type="image/png" href="{{ $favicon }}">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
@stack('head')
</head>
<body class="layout-fluid">
@php
  $adminUser = auth()->user()->loadMissing('role.permissions');
  $navScopedAgent = $adminUser->isScopedCallAgent();
  $resKey = request()->route('resource');
  $resActive = fn (...$keys) => request()->routeIs('admin.resource.*') && in_array($resKey, $keys, true);
@endphp
<div class="page">

  <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
    <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <h1 class="navbar-brand navbar-brand-autodark">
        <a href="{{ route('admin.dashboard') }}" class="text-decoration-none d-inline-flex align-items-center gap-2 py-1">
          @if (logo_url())
            <span class="side-logo-chip">{!! brand_logo_html('side-logo', setting('site_name')) !!}</span>
          @else
            <span class="text-white fs-3">{{ setting('site_name', 'Admin') }}</span>
          @endif
        </a>
      </h1>
      <div class="collapse navbar-collapse" id="sidebar-menu">
        <ul class="navbar-nav pt-lg-3">

          @if($adminUser->canSection('dashboard'))
          <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.dashboard') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l-2 0l9 -9l9 9l-2 0"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7"/><path d="M9 21v-6a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v6"/></svg></span>
              <span class="nav-link-title">Dashboard</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('incomplete'))
          <li class="nav-item {{ request()->routeIs('admin.incomplete.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.incomplete.index') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg></span>
              <span class="nav-link-title">Incomplete Orders</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('orders'))
          @php
            $pendingCount = \App\Models\Order::where('status', 'pending')
                ->when($navScopedAgent, fn ($q) => $q->where('assigned_to', $adminUser->id))
                ->when(! $navScopedAgent, fn ($q) => $q->whereNull('assigned_to'))
                ->count();
            $orderCounts = \App\Models\Order::when($navScopedAgent, fn ($q) => $q->where('assigned_to', $adminUser->id))
                ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $orderTotal = $orderCounts->sum();
            if (! $navScopedAgent) { $orderCounts['pending'] = $pendingCount; }
            $ordersOpen = request()->routeIs('admin.orders.*');
          @endphp
          <li class="nav-item dropdown {{ $ordersOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $ordersOpen ? 'show' : '' }}" href="#navbar-orders" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $ordersOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/></svg></span>
              <span class="nav-link-title">Orders
                @if($pendingCount)<span class="badge bg-red text-red-fg ms-2">{{ $pendingCount }}</span>@endif
              </span>
            </a>
            <div class="dropdown-menu {{ $ordersOpen ? 'show' : '' }}">
              <a class="dropdown-item {{ request()->routeIs('admin.orders.index') && ! request('status') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                All Orders <span class="badge bg-secondary-lt ms-auto">{{ $orderTotal }}</span>
              </a>
              @foreach(\App\Models\Order::STATUSES as $navStatus => $navLabel)
                <a class="dropdown-item {{ request('status') === $navStatus ? 'active' : '' }}" href="{{ route('admin.orders.index', ['status' => $navStatus]) }}">
                  {{ $navLabel }} <span class="badge bg-secondary-lt ms-auto">{{ $orderCounts[$navStatus] ?? 0 }}</span>
                </a>
              @endforeach
            </div>
          </li>
          @endif

          @if($adminUser->canSection('callcenter'))
          <li class="nav-item {{ request()->routeIs('admin.call-center.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.call-center.index') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-3a8 8 0 1 1 16 0v3"/><path d="M18 19c0 1.657 -2.686 3 -6 3"/><path d="M4 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3z"/><path d="M15 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3z"/></svg></span>
              <span class="nav-link-title">Call Center</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('products'))
          <li class="nav-item {{ $resActive('products') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.resource.index', 'products') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5l0 9l-8 4.5l-8 -4.5l0 -9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12l0 9"/><path d="M12 12l-8 -4.5"/></svg></span>
              <span class="nav-link-title">Products</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('categories'))
          <li class="nav-item {{ $resActive('categories') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.resource.index', 'categories') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h6v6h-6z"/><path d="M14 4h6v6h-6z"/><path d="M4 14h6v6h-6z"/><path d="M17 17m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/></svg></span>
              <span class="nav-link-title">Categories</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('reviews'))
          <li class="nav-item {{ $resActive('reviews') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.resource.index', 'reviews') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17.75l-6.172 3.245l1.179 -6.873l-5 -4.867l6.9 -1l3.086 -6.253l3.086 6.253l6.9 1l-5 4.867l1.179 6.873z"/></svg></span>
              <span class="nav-link-title">Reviews
                @if(! empty($navBadges['reviews']))<span class="badge bg-red text-red-fg ms-2">{{ $navBadges['reviews'] }}</span>@endif
              </span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('landing'))
          @php $lpOpen = request()->routeIs('admin.landing.*'); @endphp
          <li class="nav-item dropdown {{ $lpOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $lpOpen ? 'show' : '' }}" href="#navbar-landing" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $lpOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-14z"/><path d="M3 9h18"/><path d="M9 13h6"/><path d="M9 17h3"/></svg></span>
              <span class="nav-link-title">Landing Page</span>
            </a>
            <div class="dropdown-menu {{ $lpOpen ? 'show' : '' }}">
              <a class="dropdown-item {{ request()->routeIs('admin.landing.create') ? 'active' : '' }}" href="{{ route('admin.landing.create') }}">Create</a>
              <a class="dropdown-item {{ request()->routeIs('admin.landing.index') ? 'active' : '' }}" href="{{ route('admin.landing.index') }}">Manage</a>
            </div>
          </li>
          @endif

          @if($adminUser->canSection('sliders'))
          @php $slOpen = $resActive('sliders', 'banners'); @endphp
          <li class="nav-item dropdown {{ $slOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $slOpen ? 'show' : '' }}" href="#navbar-sliders" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $slOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 8h.01"/><path d="M3 6a3 3 0 0 1 3 -3h12a3 3 0 0 1 3 3v12a3 3 0 0 1 -3 3h-12a3 3 0 0 1 -3 -3v-12z"/><path d="M3 16l5 -5c.928 -.893 2.072 -.893 3 0l5 5"/><path d="M14 14l1 -1c.928 -.893 2.072 -.893 3 0l3 3"/></svg></span>
              <span class="nav-link-title">Banner &amp; Sliders</span>
            </a>
            <div class="dropdown-menu {{ $slOpen ? 'show' : '' }}">
              <a class="dropdown-item {{ $resActive('sliders') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'sliders') }}">Hero slides</a>
              <a class="dropdown-item {{ $resActive('banners') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'banners') }}">Promo banners</a>
            </div>
          </li>
          @endif

          @if($adminUser->canSection('coupons'))
          <li class="nav-item {{ $resActive('coupons') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.resource.index', 'coupons') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 15l6 -6"/><circle cx="9.5" cy="9.5" r=".5" fill="currentColor"/><circle cx="14.5" cy="14.5" r=".5" fill="currentColor"/><path d="M5 7.2a2.2 2.2 0 0 1 2.2 -2.2h1a2.2 2.2 0 0 0 1.55 -.64l.7 -.7a2.2 2.2 0 0 1 3.12 0l.7 .7a2.2 2.2 0 0 0 1.55 .64h1a2.2 2.2 0 0 1 2.2 2.2v1a2.2 2.2 0 0 0 .64 1.55l.7 .7a2.2 2.2 0 0 1 0 3.12l-.7 .7a2.2 2.2 0 0 0 -.64 1.55v1a2.2 2.2 0 0 1 -2.2 2.2h-1a2.2 2.2 0 0 0 -1.55 .64l-.7 .7a2.2 2.2 0 0 1 -3.12 0l-.7 -.7a2.2 2.2 0 0 0 -1.55 -.64h-1a2.2 2.2 0 0 1 -2.2 -2.2v-1a2.2 2.2 0 0 0 -.64 -1.55l-.7 -.7a2.2 2.2 0 0 1 0 -3.12l.7 -.7a2.2 2.2 0 0 0 .64 -1.55v-1"/></svg></span>
              <span class="nav-link-title">Coupons</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('users'))
          @php $usOpen = request()->routeIs('admin.users.*', 'admin.roles.*', 'admin.permissions.*'); @endphp
          <li class="nav-item dropdown {{ $usOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $usOpen ? 'show' : '' }}" href="#navbar-users" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $usOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg></span>
              <span class="nav-link-title">Users</span>
            </a>
            <div class="dropdown-menu {{ $usOpen ? 'show' : '' }}">
              <a class="dropdown-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">User</a>
              <a class="dropdown-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">Roles</a>
              <a class="dropdown-item {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">Permissions</a>
            </div>
          </li>
          @endif

          @if($adminUser->canSection('customers'))
          @php
            $cuOpen = $resActive('customers', 'return-requests', 'stock-alerts', 'subscribers');
            $cuBadge = ($navBadges['return-requests'] ?? 0) + ($navBadges['stock-alerts'] ?? 0);
          @endphp
          <li class="nav-item dropdown {{ $cuOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $cuOpen ? 'show' : '' }}" href="#navbar-customers" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $cuOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0"/><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/></svg></span>
              <span class="nav-link-title">Customers
                @if($cuBadge)<span class="badge bg-red text-red-fg ms-2">{{ $cuBadge }}</span>@endif
              </span>
            </a>
            <div class="dropdown-menu {{ $cuOpen ? 'show' : '' }}">
              <a class="dropdown-item {{ $resActive('customers') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'customers') }}">Customer accounts</a>
              <a class="dropdown-item {{ $resActive('return-requests') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'return-requests') }}">Returns and exchanges @if(! empty($navBadges['return-requests']))<span class="badge bg-red-lt ms-auto">{{ $navBadges['return-requests'] }}</span>@endif</a>
              <a class="dropdown-item {{ $resActive('stock-alerts') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'stock-alerts') }}">Restock alerts @if(! empty($navBadges['stock-alerts']))<span class="badge bg-red-lt ms-auto">{{ $navBadges['stock-alerts'] }}</span>@endif</a>
              <a class="dropdown-item {{ $resActive('subscribers') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'subscribers') }}">Subscribers</a>
            </div>
          </li>

          <li class="nav-item {{ request()->routeIs('admin.product-customers.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.product-customers.index') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5l0 9l-8 4.5l-8 -4.5l0 -9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12l0 9"/><path d="M12 12l-8 -4.5"/><path d="M16 5.25l-8 4.5"/></svg></span>
              <span class="nav-link-title">Product Customers</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('messages'))
          <li class="nav-item {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.messages.index') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10z"/><path d="M3 7l9 6l9 -6"/></svg></span>
              <span class="nav-link-title">Messages
                @if(! empty($unreadMessages))<span class="badge bg-red text-red-fg ms-2">{{ $unreadMessages }}</span>@endif
              </span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('mail'))
          <li class="nav-item {{ request()->routeIs('admin.mail.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.mail.home') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9 6l9 -6l-9 -6l-9 6"/><path d="M21 9v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10"/><path d="M3 19l6 -6"/><path d="M15 13l6 6"/></svg></span>
              <span class="nav-link-title">Mail</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('storefront'))
          @php $sfOpen = $resActive('testimonials', 'store-locations', 'faqs'); @endphp
          <li class="nav-item dropdown {{ $sfOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $sfOpen ? 'show' : '' }}" href="#navbar-storefront" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $sfOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l18 0"/><path d="M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4"/><path d="M5 21l0 -10.15"/><path d="M19 21l0 -10.15"/><path d="M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4"/></svg></span>
              <span class="nav-link-title">Storefront</span>
            </a>
            <div class="dropdown-menu {{ $sfOpen ? 'show' : '' }}">
              <a class="dropdown-item {{ $resActive('testimonials') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'testimonials') }}">Testimonials</a>
              <a class="dropdown-item {{ $resActive('store-locations') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'store-locations') }}">Store locations</a>
              <a class="dropdown-item {{ $resActive('faqs') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'faqs') }}">FAQs</a>
            </div>
          </li>
          @endif

          @if($adminUser->canSection('settings'))
          @php $stOpen = request()->routeIs('admin.settings') || $resActive('pages'); @endphp
          <li class="nav-item dropdown {{ $stOpen ? 'active' : '' }}">
            <a class="nav-link dropdown-toggle {{ $stOpen ? 'show' : '' }}" href="#navbar-settings" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $stOpen ? 'true' : 'false' }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z"/><path d="M12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/></svg></span>
              <span class="nav-link-title">Site Setting</span>
            </a>
            <div class="dropdown-menu {{ $stOpen ? 'show' : '' }}">
              @foreach(config('settings') as $setKey => $setGroup)
                <a class="dropdown-item {{ request()->routeIs('admin.settings') && request()->route('group', 'general') === $setKey ? 'active' : '' }}" href="{{ route('admin.settings', $setKey) }}">{{ $setGroup['title'] }}</a>
              @endforeach
              <a class="dropdown-item {{ $resActive('pages') ? 'active' : '' }}" href="{{ route('admin.resource.index', 'pages') }}">Pages</a>
            </div>
          </li>

          <li class="nav-item {{ request()->routeIs('admin.blocks.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.blocks.index') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0 -18z"/><path d="M5.7 5.7l12.6 12.6"/></svg></span>
              <span class="nav-link-title">IP Block</span>
            </a>
          </li>
          @endif

          @if($adminUser->canSection('reports'))
          <li class="nav-item {{ request()->routeIs('admin.reports') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.reports') }}">
              <span class="nav-link-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M20 18v3"/><path d="M16 16v5"/><path d="M12 13v8"/><path d="M8 16v5"/><path d="M3 11c6 0 5 -5 9 -5s3 5 9 5"/></svg></span>
              <span class="nav-link-title">Reports</span>
            </a>
          </li>
          @endif

        </ul>
      </div>
    </div>
  </aside>

  <div class="page-wrapper">
    <header class="navbar navbar-expand-md d-print-none">
      <div class="container-xl">
        @if($adminUser->canSection('orders'))
        <form action="{{ route('admin.orders.index') }}" class="d-none d-md-flex" style="max-width:320px;width:100%">
          <input type="search" name="q" class="form-control" placeholder="Search orders: invoice, phone, name">
        </form>
        @endif
        <div class="navbar-nav flex-row order-md-last align-items-center gap-3 ms-auto">
          <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18"/><path d="M12.5 3a17 17 0 0 1 0 18"/></svg>
            Visit Site
          </a>
          <div class="dropdown">
            <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
              <span class="avatar avatar-sm avatar-initial rounded-circle">{{ strtoupper(mb_substr($adminUser->name ?? 'A', 0, 1)) }}</span>
              <div class="d-none d-xl-block ps-2">
                <div>{{ $adminUser->name }}</div>
                <div class="mt-1 small text-secondary">{{ $adminUser->role_label }}</div>
              </div>
            </a>
            <div class="dropdown-menu dropdown-menu-end">
              <a href="{{ route('admin.profile') }}" class="dropdown-item">My profile</a>
              <div class="dropdown-divider"></div>
              <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button class="dropdown-item" type="submit">Logout</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </header>

    <div class="page-body">
      <div class="container-xl">
        @if(View::hasSection('actions') || View::hasSection('pretitle'))
          <div class="page-header mb-3 mt-0">
            <div class="row g-2 align-items-center">
              <div class="col">
                @hasSection('pretitle')<div class="page-pretitle">@yield('pretitle')</div>@endif
                <h2 class="page-title">@yield('title')</h2>
              </div>
              @hasSection('actions')
                <div class="col-auto ms-auto"><div class="btn-list">@yield('actions')</div></div>
              @endif
            </div>
          </div>
        @endif
        @if(session('success'))
          <div class="alert alert-success alert-dismissible" role="alert">
            {{ session('success') }}
            <a class="btn-close" data-bs-dismiss="alert" aria-label="Close"></a>
          </div>
        @endif
        @if(session('error'))
          <div class="alert alert-danger alert-dismissible" role="alert">
            {{ session('error') }}
            <a class="btn-close" data-bs-dismiss="alert" aria-label="Close"></a>
          </div>
        @endif
        @if($errors->any())
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif
        @yield('content')
      </div>
    </div>

    <footer class="footer footer-transparent d-print-none">
      <div class="container-xl text-center text-secondary small">
        {{ setting('site_name') }} Admin. Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a>
      </div>
    </footer>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/js/tabler.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script src="{{ asset('assets/admin/admin.js') }}?v={{ filemtime(public_path('assets/admin/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
