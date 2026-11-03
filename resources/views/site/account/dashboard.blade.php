@extends('layouts.site')
@section('title', 'My account')
@section('body_class', 'page-account')

@section('content')
<section class="page-hero on-dark has-img">
    @include('site.partials.hero-bg')
    <div class="wrap account-hero">
        <div>
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><span>My account</span></nav>
            <h1>Hello, {{ \Illuminate\Support\Str::of($customer->name)->explode(' ')->first() }}</h1>
            <p>{{ $customer->phone }}{{ $customer->email ? ' / '.$customer->email : '' }}</p>
        </div>
        <form method="POST" action="{{ route('account.logout') }}">
            @csrf
            <button class="btn btn-ghost-light btn-sm">Sign out</button>
        </form>
    </div>
</section>

<section class="section" x-data="accountTabs">
    <div class="wrap account-layout">
        <aside class="account-nav">
            <button type="button" data-pane="orders" class="active" x-on:click="pick">{!! icon('receipt') !!} My orders <span>{{ $orders->total() }}</span></button>
            <button type="button" data-pane="profile" x-on:click="pick">{!! icon('user') !!} Profile and address</button>
            <button type="button" data-pane="password" x-on:click="pick">{!! icon('lock') !!} Password</button>
            <a href="{{ route('wishlist') }}">{!! icon('heart') !!} Wishlist</a>
            <a href="{{ route('returns') }}">{!! icon('refresh') !!} Return or exchange</a>
        </aside>

        <div>
            @if ($errors->any())<div class="alert alert-err">{{ $errors->first() }}</div>@endif

            <div class="account-pane is-active" data-pane-body="orders">
                <h2 class="title-md">My orders</h2>
                @forelse ($orders as $o)
                    <a href="{{ route('account.order', $o->order_number) }}" class="order-row">
                        <div>
                            <strong>{{ $o->order_number }}</strong>
                            <span class="muted">{{ dhaka_time($o->created_at, 'd M Y') }} &middot; {{ $o->items_count }} {{ \Illuminate\Support\Str::plural('item', $o->items_count) }}</span>
                        </div>
                        <span class="status-pill s-{{ $o->status }}">{{ $o->status_label }}</span>
                        <strong class="order-total">{{ money($o->total) }}</strong>
                        {!! icon('chevron-right') !!}
                    </a>
                @empty
                    <div class="empty-state" style="padding:50px 0">
                        {!! icon('bag') !!}
                        <h3>No orders yet</h3>
                        <p>Orders you place while signed in will appear here.</p>
                        <a href="{{ route('shop') }}" class="btn">Start shopping {!! icon('arrow-right', 'icon icon-end') !!}</a>
                    </div>
                @endforelse
                {{ $orders->links('site.partials.pagination') }}
            </div>

            <div class="account-pane" data-pane-body="profile">
                <h2 class="title-md">Profile and delivery address</h2>
                <p class="muted">Saved details fill in the checkout for you.</p>
                <form method="POST" action="{{ route('account.profile') }}" class="form-grid">
                    @csrf @method('PUT')
                    <div class="field"><label for="name">Full name</label><input class="input" id="name" name="name" value="{{ old('name', $customer->name) }}" required></div>
                    <div class="field"><label>Mobile number</label><input class="input" value="{{ $customer->phone }}" disabled><span class="muted" style="font-size:12px">Contact us to change your number.</span></div>
                    <div class="field full"><label for="email">Email</label><input class="input" id="email" type="email" name="email" value="{{ old('email', $customer->email) }}"></div>
                    <div class="field full"><label for="address">Address</label><textarea class="textarea" id="address" name="address" rows="2">{{ old('address', $customer->address) }}</textarea></div>
                    <div class="field"><label for="city">City / district</label><input class="input" id="city" name="city" value="{{ old('city', $customer->city) }}"></div>
                    <div class="field">
                        <label for="area">Delivery area</label>
                        <select class="select" id="area" name="area">
                            <option value="">Choose</option>
                            <option value="inside" @selected($customer->area === 'inside')>Inside Dhaka</option>
                            <option value="outside" @selected($customer->area === 'outside')>Outside Dhaka</option>
                        </select>
                    </div>
                    <div class="full"><button class="btn">Save profile</button></div>
                </form>
            </div>

            <div class="account-pane" data-pane-body="password">
                <h2 class="title-md">Change password</h2>
                <form method="POST" action="{{ route('account.password') }}" style="max-width:420px">
                    @csrf @method('PUT')
                    <div class="field"><label for="current_password">Current password</label><input class="input" id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
                    <div class="field"><label for="new_password">New password</label><input class="input" id="new_password" type="password" name="password" required autocomplete="new-password"></div>
                    <div class="field"><label for="password_confirmation">Confirm new password</label><input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
                    <button class="btn">Update password</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
