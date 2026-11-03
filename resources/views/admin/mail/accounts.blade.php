@extends('admin.layout')
@section('title', 'Mail accounts')
@section('pretitle', 'Mail')
@section('actions')
    <a href="{{ route('admin.mail.home') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back to mail</a>
@endsection

@section('content')
<p class="text-secondary">Mailboxes are created in cPanel. Add one here to use it in the admin, and update its password here whenever it changes in cPanel.</p>

@foreach ($mailboxes as $box)
    <form method="POST" action="{{ route('admin.mail.accounts.update', $box) }}" class="card mb-2">
        @csrf @method('PUT')
        <div class="card-body">
            <div class="h4 mb-3 text-break">{{ $box->address }}</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name-{{ $box->id }}">Name shown to recipients</label>
                    <input class="form-control mail-input" id="name-{{ $box->id }}" name="name" required maxlength="120" value="{{ $box->name }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password-{{ $box->id }}">New password</label>
                    <input class="form-control mail-input" type="password" id="password-{{ $box->id }}" name="password" maxlength="200" autocomplete="new-password" placeholder="Leave empty to keep the current one">
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.mail.accounts.destroy', $box) }}" class="mb-4 text-end" data-confirm="Remove {{ $box->address }} from the admin? The mailbox stays in cPanel.">
        @csrf @method('DELETE')
        <button class="btn btn-link text-danger text-break">Remove from the admin</button>
    </form>
@endforeach

<form method="POST" action="{{ route('admin.mail.accounts.store') }}" class="card">
    @csrf
    <div class="card-body">
        <div class="h4 mb-3">Add a mail account</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="new-address">Address</label>
                <input class="form-control mail-input" type="email" id="new-address" name="address" required maxlength="160" value="{{ old('address') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="new-name">Name shown to recipients</label>
                <input class="form-control mail-input" id="new-name" name="name" required maxlength="120" value="{{ old('name') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="new-password">Password</label>
                <input class="form-control mail-input" type="password" id="new-password" name="password" required maxlength="200" autocomplete="new-password">
            </div>
        </div>
    </div>
    <div class="card-footer text-end">
        <button class="btn btn-primary">Add account</button>
    </div>
</form>
@endsection
