@extends('admin.layout')

@section('title', 'IP & Device Block')

@section('content')
<div class="page-header mb-3">
  <h2 class="page-title">IP &amp; Device Block Manage</h2>
  <div class="text-secondary">
    Block a whole IP, or block a single device (Device ID) so other devices on the same IP keep access.
    Device IDs come from each order, use the Block Device button on an order page, or paste an ID below.
  </div>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form action="{{ route('admin.blocks.store') }}" method="POST">
      @csrf
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label required">Type</label>
          <select name="type" class="form-select">
            <option value="ip">IP Address</option>
            <option value="device">Device ID</option>
          </select>
        </div>
        <div class="col-md-9">
          <label class="form-label required">IP No / Device ID</label>
          <input type="text" name="value" class="form-control" placeholder="e.g. 103.190.204.168 or device UUID from an order" required>
        </div>
        <div class="col-12">
          <label class="form-label required">Reason</label>
          <textarea name="reason" rows="2" class="form-control" placeholder="e.g. FAKE CUSTOMER" required></textarea>
        </div>
        <div class="col-12">
          <button class="btn btn-teal">Submit</button>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Blocked Entries</h3>
    <div class="card-actions">
      <form class="d-flex gap-2">
        <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search">
        <button class="btn btn-sm btn-primary">Search</button>
      </form>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-striped">
      <thead><tr><th class="w-1">SL</th><th>Type</th><th>IP / Device ID</th><th>Reason</th><th>Blocked At</th><th class="w-1">Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
          <tr>
            <td>{{ ($entries->firstItem() ?? 1) + $loop->index }}</td>
            <td><span class="badge bg-{{ $entry->type === 'ip' ? 'orange' : 'purple' }}-lt text-uppercase">{{ $entry->type }}</span></td>
            <td class="text-secondary" style="word-break:break-all">{{ $entry->value }}</td>
            <td class="text-uppercase">{{ $entry->reason }}</td>
            <td class="text-secondary">{{ $entry->created_at->format('d M Y, h:i A') }}</td>
            <td>
              <form action="{{ route('admin.blocks.destroy', $entry) }}" method="POST" onsubmit="return confirm('Unblock this entry?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Unblock</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-secondary py-4">Nothing blocked</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $entries->links() }}</div>
</div>
@endsection
