@extends('admin.layout')

@section('title', $user->exists ? 'Edit User' : 'Add User')

@section('content')
<div class="page-header mb-3">
  <h2 class="page-title">{{ $user->exists ? 'Edit User' : 'Add User' }}</h2>
</div>

<div class="card" style="max-width:560px">
  <div class="card-body">
    <form action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST">
      @csrf
      @if($user->exists) @method('PUT') @endif
      <div class="mb-3">
        <label class="form-label required">Name</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label required">Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label {{ $user->exists ? '' : 'required' }}">Password {{ $user->exists ? '(leave blank to keep current)' : '' }}</label>
        <input type="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }}>
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="role_id" class="form-select">
          <option value="">No role (Super Admin only if checked below)</option>
          @foreach($roles as $role)
            <option value="{{ $role->id }}" {{ (string) old('role_id', $user->role_id) === (string) $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
          @endforeach
        </select>
        <div class="text-secondary small mt-1">Role controls which admin sections the user can access.</div>
      </div>
      <label class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" name="is_admin" value="1" {{ old('is_admin', $user->is_admin) ? 'checked' : '' }} {{ $user->id === auth()->id() ? 'disabled' : '' }}>
        <span class="form-check-label">Super Admin (full access, ignores role limits)</span>
      </label>
      <button class="btn btn-primary">{{ $user->exists ? 'Update' : 'Create' }}</button>
      <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>
@endsection
