@extends('admin.layout')

@section('title', $role->exists ? 'Edit Role' : 'Create Role')

@section('content')
<div class="page-header mb-3">
  <h2 class="page-title">{{ $role->exists ? 'Edit Role: '.$role->name : 'Create Role' }}</h2>
</div>

<form action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" method="POST">
  @csrf
  @if($role->exists) @method('PUT') @endif

  <div class="card mb-3" style="max-width:480px">
    <div class="card-body">
      <label class="form-label required">Role Name</label>
      <input type="text" name="name" value="{{ old('name', $role->name) }}" class="form-control" placeholder="e.g. Manager, Order Collector" required>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header">
      <h3 class="card-title">Permissions</h3>
      <div class="card-actions">
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.perm-check').forEach(c => c.checked = true)">Select all</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.perm-check').forEach(c => c.checked = false)">Clear</button>
      </div>
    </div>
    <div class="card-body">
      @php $assigned = $role->exists ? $role->permissions->pluck('id')->all() : []; @endphp
      <div class="row g-3">
        @forelse($permissions as $module => $modulePerms)
          <div class="col-md-4 col-lg-3">
            <div class="border rounded p-2 h-100">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="text-uppercase small">{{ $module }}</strong>
                <button type="button" class="btn btn-sm btn-ghost-secondary p-0 px-1" onclick="this.closest('.border').querySelectorAll('.perm-check').forEach(c => c.checked = !c.checked)">toggle</button>
              </div>
              @foreach($modulePerms as $perm)
                <label class="form-check mb-1">
                  <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="form-check-input perm-check"
                    {{ in_array($perm->id, old('permissions', $assigned)) ? 'checked' : '' }}>
                  <span class="form-check-label">{{ $perm->name }}</span>
                </label>
              @endforeach
            </div>
          </div>
        @empty
          <p class="text-secondary">No permissions defined yet. <a href="{{ route('admin.permissions.index') }}">Create permissions</a> first.</p>
        @endforelse
      </div>
    </div>
  </div>

  <button class="btn btn-primary">{{ $role->exists ? 'Update Role' : 'Create Role' }}</button>
  <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
</form>
@endsection
