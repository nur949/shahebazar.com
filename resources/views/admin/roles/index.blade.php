@extends('admin.layout')

@section('title', 'Roles Manage')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col"><h2 class="page-title">Roles Manage</h2></div>
    <div class="col-auto"><a href="{{ route('admin.roles.create') }}" class="btn btn-primary">Create</a></div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-striped">
      <thead><tr><th class="w-1">SL</th><th>Name</th><th>Permissions</th><th>Users</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($roles as $role)
          <tr>
            <td>{{ ($roles->firstItem() ?? 1) + $loop->index }}</td>
            <td><strong>{{ $role->name }}</strong></td>
            <td><span class="badge bg-azure-lt">{{ $role->permissions_count }}</span></td>
            <td><span class="badge bg-secondary-lt">{{ $role->users_count }}</span></td>
            <td>
              <div class="btn-list flex-nowrap">
                <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-purple">Edit</a>
                <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Delete role {{ $role->name }}?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-danger">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-secondary py-4">No roles yet</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <span class="text-secondary">Showing {{ $roles->firstItem() ?? 0 }} to {{ $roles->lastItem() ?? 0 }} of {{ $roles->total() }} entries</span>
    {{ $roles->links() }}
  </div>
</div>
@endsection
