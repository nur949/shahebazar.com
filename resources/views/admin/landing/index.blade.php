@extends('admin.layout')

@section('title', 'Landing Page Manage')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col"><h2 class="page-title">Landing Page Manage</h2></div>
    <div class="col-auto"><a href="{{ route('admin.landing.create') }}" class="btn btn-primary">Create Landing Page</a></div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-vcenter card-table table-striped">
      <thead>
        <tr>
          <th class="w-1">SL</th>
          <th>Landing Page Title</th>
          <th>Product</th>
          <th>Views</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($pages as $page)
          <tr>
            <td>{{ ($pages->firstItem() ?? 1) + $loop->index }}</td>
            <td>
              <strong>{{ $page->title }}</strong>
              <span class="badge bg-{{ $page->type === 'donation' ? 'pink' : 'blue' }}-lt ms-1">{{ ucfirst($page->type) }}</span>
              <div class="text-secondary small">/lp/{{ $page->slug }}</div>
            </td>
            <td>{{ Str::limit($page->product->name ?? 'N/A', 30) }}</td>
            <td>{{ number_format($page->views) }}</td>
            <td><span class="badge bg-{{ $page->is_active ? 'green' : 'secondary' }}-lt">{{ $page->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div class="btn-list flex-nowrap">
                <a href="{{ route('landing', $page->slug) }}" target="_blank" class="btn btn-sm btn-indigo" title="View page">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/></svg>
                </a>
                <button type="button" class="btn btn-sm btn-purple" title="Copy link" onclick="navigator.clipboard.writeText('{{ url('lp/'.$page->slug) }}').then(() => this.textContent = 'Copied')">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2"/><path d="M9 3m0 2a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v0a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2z"/></svg>
                </button>
                <form action="{{ route('admin.landing.toggle', $page) }}" method="POST">
                  @csrf
                  <button class="btn btn-sm btn-{{ $page->is_active ? 'outline-warning' : 'outline-success' }}" title="{{ $page->is_active ? 'Deactivate' : 'Activate' }}">
                    {{ $page->is_active ? 'Off' : 'On' }}
                  </button>
                </form>
                <a href="{{ route('admin.landing.edit', $page) }}" class="btn btn-sm btn-azure" title="Edit">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"/><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"/></svg>
                </a>
                <form action="{{ route('admin.landing.destroy', $page) }}" method="POST" onsubmit="return confirm('Delete this landing page?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-danger" title="Delete">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-secondary py-4">No landing pages yet. <a href="{{ route('admin.landing.create') }}">Create one</a>.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <span class="text-secondary">Showing {{ $pages->firstItem() ?? 0 }} to {{ $pages->lastItem() ?? 0 }} of {{ $pages->total() }} entries</span>
    {{ $pages->links() }}
  </div>
</div>
@endsection
