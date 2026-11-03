@extends('admin.layout')

@section('title', 'Permissions Registry')

@section('content')
<div class="card mb-3">
  <div class="card-body">
    <div class="row align-items-center">
      <div class="col">
        <h2 class="page-title d-flex align-items-center gap-2 mb-1">
          Permissions Registry
          <span class="badge bg-purple-lt">LIVE SECURITY</span>
        </h2>
        <div class="text-secondary">Define and manage security checkpoints and access rules for the administration pipeline.</div>
      </div>
      <div class="col-auto">
        <button class="btn btn-purple" data-bs-toggle="collapse" data-bs-target="#createPerm">
          Create Permission
        </button>
      </div>
    </div>
    <div class="collapse mt-3" id="createPerm">
      <form action="{{ route('admin.permissions.store') }}" method="POST" class="row g-2">
        @csrf
        <div class="col-md-5">
          <input type="text" name="name" class="form-control" placeholder="permission-name (e.g. orders-status-change)" required>
        </div>
        <div class="col-md-4">
          <select name="module" class="form-select" required>
            <option value="">Module category</option>
            @foreach(\App\Models\Permission::MODULES as $m)
              <option value="{{ $m }}">{{ ucfirst($m) }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary w-100">Save Permission</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="filter-chips mb-3">
  <a href="{{ route('admin.permissions.index') }}" class="btn {{ ! $module ? 'active' : '' }}">All Checkpoints</a>
  @foreach(\App\Models\Permission::MODULES as $m)
    <a href="{{ route('admin.permissions.index', ['module' => $m]) }}" class="btn {{ $module === $m ? 'active' : '' }}">{{ ucfirst($m) }}</a>
  @endforeach
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead><tr><th class="w-1">SL</th><th>Permission Name</th><th>Module Category</th><th class="w-1">Action</th></tr></thead>
      <tbody>
        @forelse($permissions as $perm)
          <tr>
            <td class="text-secondary">#{{ ($permissions->firstItem() ?? 1) + $loop->index }}</td>
            <td><span class="badge bg-secondary-lt fs-5">{{ $perm->name }}</span></td>
            <td><span class="badge bg-azure-lt text-uppercase">{{ $perm->module }}</span></td>
            <td>
              <div class="btn-list flex-nowrap">
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $perm->id }}">Edit</button>
                <form action="{{ route('admin.permissions.destroy', $perm) }}" method="POST" onsubmit="return confirm('Delete permission {{ $perm->name }}?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <tr class="collapse" id="edit-{{ $perm->id }}">
            <td colspan="4" class="bg-secondary-subtle">
              <form action="{{ route('admin.permissions.update', $perm) }}" method="POST" class="row g-2">
                @csrf @method('PUT')
                <div class="col-md-5"><input type="text" name="name" value="{{ $perm->name }}" class="form-control form-control-sm" required></div>
                <div class="col-md-4">
                  <select name="module" class="form-select form-select-sm">
                    @foreach(\App\Models\Permission::MODULES as $m)
                      <option value="{{ $m }}" {{ $perm->module === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-3"><button class="btn btn-sm btn-primary w-100">Update</button></div>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center text-secondary py-4">No permissions in this module</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $permissions->links() }}</div>
</div>
@endsection
