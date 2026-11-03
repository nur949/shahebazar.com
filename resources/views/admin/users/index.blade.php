@extends('admin.layout')

@section('title', 'Admin Users')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col"><h2 class="page-title">Admin Users</h2></div>
    <div class="col-auto"><a href="{{ route('admin.users.create') }}" class="btn btn-primary">Add User</a></div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th class="w-1"></th></tr></thead>
      <tbody>
        @foreach($users as $user)
          <tr>
            <td>
              <span class="avatar avatar-sm avatar-initial rounded-circle me-2">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
              {{ $user->name }} @if($user->id === auth()->id())<span class="badge bg-blue-lt">You</span>@endif
            </td>
            <td>{{ $user->email }}</td>
            <td>
              @if($user->is_admin)<span class="badge bg-purple-lt">Super Admin</span>
              @elseif($user->role)<span class="badge bg-azure-lt">{{ $user->role->name }}</span>
              @else <span class="text-secondary">N/A</span>@endif
            </td>
            <td class="text-secondary">{{ $user->created_at->format('d M Y, h:i A') }}</td>
            <td>
              <div class="btn-list flex-nowrap">
                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                @if($user->id !== auth()->id())
                  <form action="{{ route('admin.users.destroy', $user) }}" method="POST" onsubmit="return confirm('Delete user?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                @endif
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $users->links() }}</div>
</div>
@endsection
