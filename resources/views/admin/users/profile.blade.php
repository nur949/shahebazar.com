@extends('admin.layout')

@section('title', 'My Profile')

@section('content')
<div class="page-header mb-3">
  <h2 class="page-title">My Profile</h2>
  <div class="text-secondary">{{ $user->role_label }}</div>
</div>

<div class="card" style="max-width:560px">
  <div class="card-body">
    <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
      @csrf @method('PUT')
      <div class="mb-3">
        <label class="form-label required">Name</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label required">Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Photo</label>
        @if($user->avatar)<div class="mb-2"><img src="{{ media($user->avatar) }}" alt="" class="thumb"></div>@endif
        <input type="file" name="avatar" class="form-control" accept="image/*">
      </div>
      <hr>
      <div class="form-section-title">Change password</div>
      <div class="mb-3">
        <label class="form-label">Current password</label>
        <input type="password" name="current_password" class="form-control" autocomplete="current-password">
      </div>
      <div class="mb-3">
        <label class="form-label">New password</label>
        <input type="password" name="password" class="form-control" autocomplete="new-password">
        <div class="text-secondary small mt-1">At least 8 characters with letters and numbers. Leave empty to keep the current one.</div>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm new password</label>
        <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
      </div>
      <button class="btn btn-primary">Save profile</button>
    </form>
  </div>
</div>
@endsection
