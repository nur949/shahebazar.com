@extends('admin.layout')

@section('title', 'Incomplete Orders')

@section('content')
<form id="bulkCleanForm" action="{{ route('admin.incomplete.bulk-destroy') }}" method="POST">@csrf</form>
<form id="bulkMakeForm" action="{{ route('admin.incomplete.bulk-make-order') }}" method="POST">@csrf</form>

<div class="card mb-3">
  <div class="card-body">
    <div class="row align-items-center g-2">
      <div class="col">
        <h2 class="page-title d-flex align-items-center gap-2 mb-1">
          Incomplete Orders Pipeline
          <span class="badge bg-green-lt">
            <span class="status-dot status-dot-animated bg-green me-1"></span>LIVE RECOVERY ACTIVE
          </span>
        </h2>
        <div class="text-secondary">Monitor real-time checkouts and recover abandoned carts with one-click call or WhatsApp outreach.</div>
      </div>
    </div>
  </div>
</div>

<div class="row row-deck row-cards mb-3">
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <div class="subheader">Total Abandoned Carts</div>
        <div class="h2 mb-0">{{ number_format($stats['total']) }}</div>
      </div>
      <span class="avatar bg-red-lt">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/></svg>
      </span>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <div class="subheader">Showing on Page</div>
        <div class="h2 mb-0">{{ $stats['showing'] }}</div>
      </div>
      <span class="avatar bg-azure-lt">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/></svg>
      </span>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <div class="subheader">WhatsApp Ready</div>
        <div class="h2 mb-0">{{ number_format($stats['whatsapp_ready']) }}</div>
      </div>
      <span class="avatar bg-green-lt">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9"/><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1"/></svg>
      </span>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <div class="subheader">Latest Activity</div>
        <div class="h3 mb-0">{{ $stats['latest'] ? \Carbon\Carbon::parse($stats['latest'])->diffForHumans() : 'N/A' }}</div>
      </div>
      <span class="avatar bg-purple-lt">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"/><path d="M12 7v5l3 3"/></svg>
      </span>
    </div></div>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-2">
    <form class="row g-2 align-items-center">
      <div class="col">
        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search by customer name, phone number, address or IP address...">
        @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
      </div>
      <div class="col-auto"><button class="btn btn-primary">Search</button></div>
      <div class="col-auto">
        <div class="filter-chips">
          <a href="{{ route('admin.incomplete.index', array_filter(['q' => $q])) }}" class="btn {{ $filter === 'all' ? 'active' : '' }}">All Carts</a>
          <a href="{{ route('admin.incomplete.index', array_filter(['q' => $q, 'filter' => 'whatsapp'])) }}" class="btn {{ $filter === 'whatsapp' ? 'active' : '' }}">WhatsApp Ready</a>
          <a href="{{ route('admin.incomplete.index', array_filter(['q' => $q, 'filter' => 'nophone'])) }}" class="btn {{ $filter === 'nophone' ? 'active' : '' }}">No Phone</a>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-2">
  <div class="input-group" style="max-width:360px">
    <select id="bulkAgent" class="form-select">
      <option value="">Make order, unassigned</option>
      <option value="random">Make order + assign randomly</option>
      @foreach(\App\Models\User::whereNotNull('role_id')->where('is_admin', false)->orderBy('name')->get() as $agentOption)
        <option value="{{ $agentOption->id }}">Make order + assign: {{ $agentOption->name }}</option>
      @endforeach
    </select>
    <button type="button" class="btn btn-purple" onclick="submitBulkMake()">Make Orders</button>
  </div>
  <button type="button" class="btn btn-danger" onclick="submitBulkClean()">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="me-1"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
    Clean Selected Carts
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead>
        <tr>
          <th class="w-1"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.cart-check').forEach(c => c.checked = this.checked)"></th>
          <th>Customer &amp; IP</th>
          <th>Contact Number</th>
          <th>Delivery Address</th>
          <th>Cart Products</th>
          <th>Last Updated</th>
          <th>Recovery Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($rows as $row)
          @php $displayName = $row->name ?: 'Anonymous Customer'; @endphp
          <tr>
            <td><input type="checkbox" value="{{ $row->id }}" class="form-check-input cart-check"></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="avatar bg-purple text-white fw-bold">{{ strtoupper(mb_substr($displayName, 0, 2)) }}</span>
                <div>
                  <div class="fw-semibold">{{ $displayName }}</div>
                  <div class="text-secondary small">{{ $row->ip ?? 'No IP' }} <span class="badge bg-secondary-lt ms-1">#{{ $row->id }}</span></div>
                </div>
              </div>
            </td>
            <td>
              @if($row->phone)
                <span class="badge bg-azure-lt fs-5">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/></svg>
                  {{ $row->phone }}
                </span>
              @else
                <span class="text-secondary fst-italic">No phone entered</span>
              @endif
            </td>
            <td class="text-secondary" style="max-width:200px">
              @if($row->address)
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z"/></svg>
                {{ Str::limit($row->address, 60) }}
              @else
                <span class="fst-italic">No address entered yet</span>
              @endif
            </td>
            <td>
              @foreach((array) $row->cart as $item)
                <span class="badge bg-teal-lt mb-1">{{ Str::limit($item['name'] ?? '', 30) }} × {{ $item['qty'] ?? 1 }}</span>
              @endforeach
              <div class="small fw-bold">{{ bdt($row->cart_total) }}</div>
            </td>
            <td>
              <div class="fw-semibold">{{ $row->updated_at->diffForHumans() }}</div>
              <div class="text-secondary small">{{ $row->updated_at->format('d M, Y - h:i A') }}</div>
            </td>
            <td>
              <div class="btn-list flex-nowrap">
                @if($row->phone)
                  <a href="tel:{{ $row->phone }}" class="btn btn-sm btn-azure" title="Call">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/></svg>
                  </a>
                  @php $wa = preg_replace('/\D/', '', $row->phone); $wa = str_starts_with($wa, '0') ? '88'.$wa : $wa; @endphp
                  <a href="https://wa.me/{{ $wa }}?text={{ urlencode('আসসালামু আলাইকুম! আপনি '.setting('site_name').' এ অর্ডারটি সম্পন্ন করেননি। আমরা কি সাহায্য করতে পারি?') }}" target="_blank" rel="noopener" class="btn btn-sm btn-success" title="WhatsApp">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9"/><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1"/></svg>
                  </a>
                @endif
                <form action="{{ route('admin.incomplete.destroy', $row) }}" method="POST" onsubmit="return confirm('Remove this cart?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger" title="Delete">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
                  </button>
                </form>
              </div>
              @if($row->phone && $row->cart)
                <form action="{{ route('admin.incomplete.make-order', $row) }}" method="POST" class="mt-1" onsubmit="return confirm('Create a real order from this cart?')">
                  @csrf
                  <button class="btn btn-sm btn-purple w-100">Make Order</button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-secondary py-4">No incomplete orders</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $rows->links() }}</div>
</div>

@push('scripts')
<script>
function checkedIds(){
  return Array.from(document.querySelectorAll('.cart-check:checked')).map(c => c.value);
}
function fillForm(form, ids, extra){
  form.querySelectorAll('input[name="ids[]"], input[name="agent_id"]').forEach(el => el.remove());
  ids.forEach(id => {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
    form.appendChild(inp);
  });
  if (extra) {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'agent_id'; inp.value = extra;
    form.appendChild(inp);
  }
}
function submitBulkMake(){
  const ids = checkedIds();
  if (! ids.length) return alert('Select at least one cart');
  if (! confirm('Create real order(s) from ' + ids.length + ' selected cart(s)? Carts missing name/phone will be skipped.')) return;
  const form = document.getElementById('bulkMakeForm');
  fillForm(form, ids, document.getElementById('bulkAgent').value);
  form.submit();
}
function submitBulkClean(){
  const ids = checkedIds();
  if (! ids.length) return alert('Select at least one cart');
  if (! confirm('Delete ' + ids.length + ' selected cart(s)?')) return;
  const form = document.getElementById('bulkCleanForm');
  fillForm(form, ids, null);
  form.submit();
}
</script>
@endpush
@endsection
