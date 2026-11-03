@extends('admin.layout')

@section('title', 'Orders')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col">
      <h2 class="page-title">
        {{ $status ? \App\Models\Order::STATUSES[$status].' Orders' : 'All Orders' }}
        <span class="badge bg-purple-lt ms-2">{{ number_format($orders->total()) }}</span>
        <span class="badge bg-azure-lt ms-1" id="selectedBadge" style="display:none"></span>
      </h2>
    </div>
    <div class="col-auto">
      <form class="d-flex gap-2">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Invoice / phone / name">
        <button class="btn btn-primary">Search</button>
      </form>
    </div>
  </div>
</div>

@if($status === 'pending' && ! auth()->user()->isScopedCallAgent())
  @php
    $pendingAssignedTotal = $pendingByAgent->sum('count');
    $pendingGrandTotal = $pendingUnassignedCount + $pendingAssignedTotal;
    $baseQuery = array_filter(['q' => $q, 'per_page' => $perPage]);
  @endphp
  <div class="row row-cards mb-3 g-2">
    <div class="col-6 col-md-3 col-lg-2">
      <a href="{{ route('admin.orders.index', ['status' => 'pending'] + $baseQuery) }}" class="card card-link {{ ! $agentFilter ? 'border-primary' : '' }}" style="text-decoration:none">
        <div class="card-body py-2 px-3">
          <div class="text-secondary small">Unassigned</div>
          <div class="h3 mb-0 {{ ! $agentFilter ? 'text-primary' : '' }}">{{ $pendingUnassignedCount }}</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3 col-lg-2">
      <a href="{{ route('admin.orders.index', ['status' => 'pending', 'agent' => 'all'] + $baseQuery) }}" class="card card-link {{ $agentFilter === 'all' ? 'border-primary' : '' }}" style="text-decoration:none">
        <div class="card-body py-2 px-3">
          <div class="text-secondary small">All Pending</div>
          <div class="h3 mb-0 {{ $agentFilter === 'all' ? 'text-primary' : '' }}">{{ $pendingGrandTotal }}</div>
        </div>
      </a>
    </div>
    @foreach($pendingByAgent as $row)
      <div class="col-6 col-md-3 col-lg-2">
        <a href="{{ route('admin.orders.index', ['status' => 'pending', 'agent' => $row['id']] + $baseQuery) }}" class="card card-link {{ (string) $agentFilter === (string) $row['id'] ? 'border-primary' : '' }}" style="text-decoration:none">
          <div class="card-body py-2 px-3">
            <div class="text-secondary small text-truncate" title="{{ $row['name'] }}">{{ $row['name'] }}</div>
            <div class="h3 mb-0 {{ (string) $agentFilter === (string) $row['id'] ? 'text-primary' : '' }}">{{ $row['count'] }}</div>
          </div>
        </a>
      </div>
    @endforeach
  </div>
@endif

@if($status === 'cancelled' && ! auth()->user()->isScopedCallAgent())
  @php $cancelBaseQuery = array_filter(['q' => $q, 'per_page' => $perPage]); @endphp
  <div class="row row-cards mb-3 g-2">
    <div class="col-6 col-md-3 col-lg-2">
      <a href="{{ route('admin.orders.index', ['status' => 'cancelled'] + $cancelBaseQuery) }}" class="card card-link {{ $blockedFilter !== 'only' ? 'border-primary' : '' }}" style="text-decoration:none">
        <div class="card-body py-2 px-3">
          <div class="text-secondary small">Cancelled</div>
          <div class="h3 mb-0 {{ $blockedFilter !== 'only' ? 'text-primary' : '' }}">{{ $cancelledCleanCount }}</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3 col-lg-2">
      <a href="{{ route('admin.orders.index', ['status' => 'cancelled', 'blocked' => 'only'] + $cancelBaseQuery) }}" class="card card-link {{ $blockedFilter === 'only' ? 'border-danger' : '' }}" style="text-decoration:none">
        <div class="card-body py-2 px-3">
          <div class="text-secondary small">Blocked &amp; Cancelled</div>
          <div class="h3 mb-0 {{ $blockedFilter === 'only' ? 'text-danger' : '' }}">{{ $cancelledBlockedCount }}</div>
        </div>
      </a>
    </div>
  </div>
@endif

<form id="bulkForm" action="{{ route('admin.orders.bulk-status') }}" method="POST">
  @csrf
  <div class="card mb-3">
    <div class="card-body py-2">
      <div class="row g-2 align-items-center">
        @if(auth()->user()->hasPerm('orders-status-change'))
        <div class="col-auto">
          <div class="input-group">
            <select name="status" class="form-select" required>
              <option value="">Change status to...</option>
              @foreach(\App\Models\Order::STATUSES as $s => $sLabel)
                <option value="{{ $s }}">{{ $sLabel }}</option>
              @endforeach
            </select>
            <button class="btn btn-purple" type="submit" onclick="return document.querySelectorAll('.order-check:checked').length > 0 || (alert('Select at least one order'), false)">Apply to selected</button>
          </div>
        </div>
        @endif
        @if(auth()->user()->hasPerm('callcenter-assign'))
        <div class="col-auto">
          <div class="input-group">
            <select id="assignAgent" class="form-select">
              <option value="">Unassign</option>
              <option value="random" selected>Assign randomly</option>
              @foreach(\App\Models\User::whereNotNull('role_id')->where('is_admin', false)->orderBy('name')->get() as $agentOption)
                <option value="{{ $agentOption->id }}">{{ $agentOption->name }}</option>
              @endforeach
            </select>
            <button class="btn btn-indigo" type="button" onclick="submitBulkAssign()">Assign selected</button>
          </div>
        </div>
        @endif
        <div class="col-auto">
          <a href="javascript:window.print()" class="btn btn-azure">Print</a>
        </div>
        @if(auth()->user()->hasPerm('orders-courier-send'))
        @php $courierColors = ['steadfast' => 'orange', 'pathao' => 'red', 'carrybee' => 'yellow']; @endphp
        @foreach(['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'carrybee' => 'Carrybee'] as $courierKey => $courierLabel)
          <div class="col-auto">
            <button type="button" class="btn btn-{{ $courierColors[$courierKey] ?? 'secondary' }}" onclick="submitCourier('{{ $courierKey }}', '{{ $courierLabel }}')">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M5 17h-2v-11a1 1 0 0 1 1 -1h9v12m-4 0h6m4 0h2v-6h-8m0 -5h5l3 5"/></svg>
              {{ $courierLabel }}
            </button>
          </div>
        @endforeach
        @endif
        @if(auth()->user()->canSection('settings'))
        <div class="col-auto">
          <button type="button" class="btn btn-dark" onclick="submitBlock('ip')">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0 -18z"/><path d="M5.7 5.7l12.6 12.6"/></svg>
            Block IP
          </button>
        </div>
        <div class="col-auto">
          <button type="button" class="btn btn-outline-dark" onclick="submitBlock('device')">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0 -18z"/><path d="M5.7 5.7l12.6 12.6"/></svg>
            Block Device
          </button>
        </div>
        @endif
        <div class="col-auto ms-auto">
          <div class="d-flex align-items-center gap-2">
            <span class="text-secondary">Per page</span>
            <select class="form-select form-select-sm" style="width:80px" onchange="location.href='{{ route('admin.orders.index') }}?{{ http_build_query(array_filter(['status' => $status, 'q' => $q])) }}&per_page=' + this.value">
              @foreach([10, 20, 50, 100] as $n)
                <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
              @endforeach
            </select>
            <span class="badge bg-purple-lt">Total: {{ $orders->total() }} (showing {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }})</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead>
          <tr>
            <th class="w-1"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.order-check').forEach(c => c.checked = this.checked)"></th>
            <th class="w-1">Action</th>
            <th>Invoice</th>
            <th>Contact / Status</th>
            <th>Products</th>
          </tr>
        </thead>
        <tbody>
          @forelse($orders as $order)
            <tr>
              <td><input type="checkbox" name="ids[]" value="{{ $order->id }}" class="form-check-input order-check"></td>
              <td>
                <div class="btn-list flex-column">
                  <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-primary" title="View">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/></svg>
                    View
                  </a>
                  @if(auth()->user()->hasPerm('orders-invoice-print'))
                    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                  @endif
                  @if(auth()->user()->hasPerm('orders-delete'))
                    <button type="submit" form="del-{{ $order->id }}" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete order {{ $order->order_number }}? Stock will be returned.')">Delete</button>
                  @endif
                  <button type="button" class="btn btn-sm btn-teal" onclick="fraudCheck('{{ $order->phone }}')">Fraud Check</button>
                </div>
              </td>
              <td>
                <div class="small">
                  <div>SL: {{ ($orders->firstItem() ?? 1) + $loop->index }}</div>
                  <div>Invoice: <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold">{{ $order->order_number }}</a></div>
                  <div>Payment: {{ $order->payment_label }} @if($order->payment_method !== 'cod')<span class="badge bg-{{ $order->payment_status === 'paid' ? 'green' : 'orange' }}-lt">{{ ucfirst($order->payment_status) }}</span>@endif</div>
                  @if($order->transaction_id)<div>TrxID: <code>{{ $order->transaction_id }}</code></div>@endif
                  <div>Date: {{ $order->created_at->format('d-m-Y') }}</div>
                  <div>Time: {{ $order->created_at->format('h:i:s a') }}</div>
                  <div>Name: <strong>{{ $order->customer_name }}</strong></div>
                  <div class="text-secondary">Address: {{ Str::limit($order->address, 50) }}</div>
                </div>
              </td>
              <td>
                <div class="small">
                  <div class="mb-1">
                    Phone: {{ $order->phone }}
                    <a href="tel:{{ $order->phone }}" class="badge bg-teal text-teal-fg ms-1">
                      <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/></svg>
                      Call
                    </a>
                  </div>
                  <div>Assign: @if($order->agent)<span class="badge bg-indigo-lt">{{ $order->agent->name }}</span>@else <span class="text-secondary">Not assigned</span>@endif</div>
                  <div>Amount: <span class="fw-bold text-success">{{ bdt($order->total) }}</span></div>
                  <div>IP: {{ $order->ip ?? 'N/A' }}</div>
                  <div>Status: <span class="badge bg-{{ $order->status_color }}-lt">{{ $order->status_label }}</span></div>
                  @if($order->courier)
                    <div>Courier: <span class="badge bg-orange-lt">{{ $order->courier_label }} {{ $order->tracking_code ?: $order->consignment_id }}</span></div>
                  @endif
                  @if($order->note)
                    <div class="text-danger">Note: {{ Str::limit($order->note, 40) }}</div>
                  @endif

                  <div class="mt-1" id="inline-comments-{{ $order->id }}">
                    @foreach($order->comments as $comment)
                      <div class="text-danger">
                        <strong>{{ $comment->author_name }}:</strong> {{ $comment->body }}
                        <span class="text-secondary">({{ $comment->created_at->format('d M, h:i A') }})</span>
                      </div>
                    @endforeach
                  </div>

                  <button type="button" class="btn btn-sm btn-azure mt-1" onclick="openComments({{ $order->id }}, '{{ $order->order_number }}')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M8 9h8"/><path d="M8 13h6"/><path d="M18 4a3 3 0 0 1 3 3v8a3 3 0 0 1 -3 3h-5l-5 3v-3h-2a3 3 0 0 1 -3 -3v-8a3 3 0 0 1 3 -3h12z"/></svg>
                    Comment <span class="badge bg-white text-azure ms-1" id="cc-{{ $order->id }}">{{ $order->comments_count }}</span>
                  </button>
                </div>
              </td>
              <td>
                @foreach($order->items as $item)
                  <div class="d-flex align-items-center gap-2 {{ ! $loop->last ? 'border-bottom pb-1 mb-1' : '' }}">
                    @if($item->image)
                      <img src="{{ media($item->image) }}" class="table-img" alt="">
                    @endif
                    <div class="small">
                      <div>Product: {{ Str::limit($item->name, 35) }}</div>
                      @if($item->variant || $item->color)<div class="text-secondary">{{ collect([$item->variant, $item->color])->filter()->implode(' / ') }}</div>@endif
                      <div>Qty: {{ $item->qty }}</div>
                      <div>Price: {{ bdt($item->price) }}</div>
                    </div>
                  </div>
                @endforeach
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">No orders found</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="card-footer">{{ $orders->links() }}</div>
  </div>
</form>

@if(auth()->user()->hasPerm('orders-delete'))
  @foreach($orders as $order)
    <form id="del-{{ $order->id }}" action="{{ route('admin.orders.destroy', $order) }}" method="POST">@csrf @method('DELETE')</form>
  @endforeach
@endif

<form id="bulkAssignForm" action="{{ route('admin.orders.bulk-assign') }}" method="POST">@csrf</form>
<form id="courierForm" action="{{ route('admin.orders.bulk-courier') }}" method="POST">@csrf</form>
<form id="blockForm" action="{{ route('admin.orders.bulk-block') }}" method="POST">@csrf</form>

<div class="modal fade" id="commentModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Comments <span class="text-secondary" id="commentInvoice"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form onsubmit="return addComment(event)" class="mb-3">
          <label class="form-label">Add a comment as <strong>{{ auth()->user()->name }}</strong></label>
          <div class="input-group">
            <input type="text" id="commentBody" class="form-control" placeholder="e.g. NO RESPONSE CALL, 05 AUGUST 11am" maxlength="1000" required>
            <button class="btn btn-primary" type="submit" id="commentSubmit">Post</button>
          </div>
          <div class="text-danger small mt-1" id="commentError"></div>
        </form>
        <div id="commentList"></div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="fraudModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Fraud Check Result <span class="text-secondary" id="fraudPhone"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="fraudBody">
        <div class="text-center py-4 text-secondary">Checking courier history...</div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
function updateSelectedBadge(){
  const n = document.querySelectorAll('.order-check:checked').length;
  const badge = document.getElementById('selectedBadge');
  badge.style.display = n ? '' : 'none';
  badge.textContent = n + ' selected';
}
document.addEventListener('change', e => {
  if (e.target.classList.contains('order-check') || e.target.type === 'checkbox') updateSelectedBadge();
});
function submitBulkAssign(){
  const ids = Array.from(document.querySelectorAll('.order-check:checked')).map(c => c.value);
  if (! ids.length) return alert('Select at least one order');
  const agent = document.getElementById('assignAgent');
  const label = agent.options[agent.selectedIndex].text;
  if (! confirm(label + ': ' + ids.length + ' order(s)?')) return;
  const form = document.getElementById('bulkAssignForm');
  form.querySelectorAll('input[name="ids[]"], input[name="agent_id"]').forEach(el => el.remove());
  ids.forEach(id => {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
    form.appendChild(inp);
  });
  const ai = document.createElement('input');
  ai.type = 'hidden'; ai.name = 'agent_id'; ai.value = agent.value;
  form.appendChild(ai);
  form.submit();
}

function submitCourier(courier, label){
  const ids = Array.from(document.querySelectorAll('.order-check:checked')).map(c => c.value);
  if (! ids.length) return alert('Select at least one order');
  if (! confirm('Send ' + ids.length + ' order(s) to ' + label + '?')) return;
  const form = document.getElementById('courierForm');
  form.querySelectorAll('input[name="ids[]"], input[name="courier"]').forEach(el => el.remove());
  ids.forEach(id => {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
    form.appendChild(inp);
  });
  const ci = document.createElement('input');
  ci.type = 'hidden'; ci.name = 'courier'; ci.value = courier;
  form.appendChild(ci);
  form.submit();
}

let currentCommentOrder = null;

function renderComments(list){
  if (! list.length) {
    document.getElementById('commentList').innerHTML = '<div class="text-secondary text-center py-3">No comments yet.</div>';
    return;
  }
  document.getElementById('commentList').innerHTML = list.map(c =>
    '<div class="border-start border-3 border-azure ps-3 py-2 mb-2 bg-light rounded">' +
      '<div class="d-flex justify-content-between flex-wrap gap-1">' +
        '<strong class="text-azure">' + escapeHtml(c.author) + '</strong>' +
        '<span class="text-secondary small">' + c.time + ' (' + c.ago + ')</span>' +
      '</div>' +
      '<div>' + escapeHtml(c.body) + '</div>' +
    '</div>'
  ).join('');
}

function escapeHtml(s){
  const d = document.createElement('div');
  d.textContent = s;
  return d.innerHTML;
}

function openComments(orderId, invoice){
  currentCommentOrder = orderId;
  document.getElementById('commentInvoice').textContent = '(' + invoice + ')';
  document.getElementById('commentBody').value = '';
  document.getElementById('commentError').textContent = '';
  document.getElementById('commentList').innerHTML = '<div class="text-secondary text-center py-3">Loading...</div>';
  new bootstrap.Modal(document.getElementById('commentModal')).show();
  fetch('{{ url(config('app.admin_path').'/orders') }}/' + orderId + '/comments', {headers: {'Accept': 'application/json'}})
    .then(r => r.json())
    .then(d => renderComments(d.comments || []))
    .catch(() => { document.getElementById('commentList').innerHTML = '<div class="alert alert-danger mb-0">Could not load comments.</div>'; });
}

function addComment(e){
  e.preventDefault();
  const body = document.getElementById('commentBody').value.trim();
  if (! body) return false;
  const btn = document.getElementById('commentSubmit');
  btn.disabled = true; btn.textContent = 'Saving...';
  document.getElementById('commentError').textContent = '';

  fetch('{{ url(config('app.admin_path').'/orders') }}/' + currentCommentOrder + '/comments', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
    body: JSON.stringify({body: body}),
  })
    .then(r => r.json().then(d => ({status: r.status, d: d})))
    .then(({status, d}) => {
      if (status !== 200 || ! d.ok) {
        document.getElementById('commentError').textContent = d.message || 'Could not save comment.';
        return;
      }
      document.getElementById('commentBody').value = '';
      // Prepend without reloading the page.
      const list = document.getElementById('commentList');
      if (list.querySelector('.text-center')) list.innerHTML = '';
      list.insertAdjacentHTML('afterbegin',
        '<div class="border-start border-3 border-azure ps-3 py-2 mb-2 bg-light rounded">' +
          '<div class="d-flex justify-content-between flex-wrap gap-1">' +
            '<strong class="text-azure">' + escapeHtml(d.comment.author) + '</strong>' +
            '<span class="text-secondary small">' + d.comment.time + ' (' + d.comment.ago + ')</span>' +
          '</div><div>' + escapeHtml(d.comment.body) + '</div></div>');
      const badge = document.getElementById('cc-' + currentCommentOrder);
      if (badge) badge.textContent = d.count;

      // Mirror it into the row's inline comment list.
      const inline = document.getElementById('inline-comments-' + currentCommentOrder);
      if (inline) {
        inline.insertAdjacentHTML('afterbegin',
          '<div class="text-danger"><strong>' + escapeHtml(d.comment.author) + ':</strong> ' +
          escapeHtml(d.comment.body) + ' <span class="text-secondary">(' + d.comment.time + ')</span></div>');
      }
    })
    .catch(() => { document.getElementById('commentError').textContent = 'Request failed.'; })
    .finally(() => { btn.disabled = false; btn.textContent = 'Post'; });

  return false;
}

function submitBlock(type){
  const ids = Array.from(document.querySelectorAll('.order-check:checked')).map(c => c.value);
  if (! ids.length) return alert('Select at least one order');
  const label = type === 'ip' ? 'IP' : 'device';
  if (! confirm('Block the ' + label + ' behind ' + ids.length + ' selected order(s)? This stops checkout from that ' + label + ' immediately.')) return;
  const reason = prompt('Reason for this block (shown in IP Block list):', 'Suspicious orders') || 'Bulk blocked from order list';
  const form = document.getElementById('blockForm');
  form.querySelectorAll('input[name="ids[]"], input[name="type"], input[name="reason"]').forEach(el => el.remove());
  ids.forEach(id => {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
    form.appendChild(inp);
  });
  const ti = document.createElement('input');
  ti.type = 'hidden'; ti.name = 'type'; ti.value = type;
  form.appendChild(ti);
  const ri = document.createElement('input');
  ri.type = 'hidden'; ri.name = 'reason'; ri.value = reason;
  form.appendChild(ri);
  form.submit();
}

function fraudCheck(phone){
  const modal = new bootstrap.Modal(document.getElementById('fraudModal'));
  document.getElementById('fraudPhone').textContent = '(' + phone + ')';
  document.getElementById('fraudBody').innerHTML = '<div class="text-center py-4 text-secondary">Checking courier history...</div>';
  modal.show();
  fetch('{{ route('admin.orders.fraud-check') }}?phone=' + encodeURIComponent(phone), {headers: {'Accept': 'application/json'}})
    .then(r => r.json())
    .then(d => {
      if (! d.ok) {
        document.getElementById('fraudBody').innerHTML = '<div class="alert alert-danger mb-0">' + d.message + '</div>';
        return;
      }
      const KNOWN_LOGOS = ['pathao', 'steadfast', 'parceldex', 'courierfast', 'redx', 'paperfly'];
      function courierLogo(name){
        const slug = (name || '').toLowerCase().replace(/[^a-z]/g, '');
        return KNOWN_LOGOS.includes(slug)
          ? '{{ asset('images/couriers') }}/' + slug + '.png'
          : '{{ asset('images/couriers') }}/generic.svg';
      }
      let html = '<div class="table-responsive"><table class="table table-vcenter"><thead class="table-dark"><tr><th>Logo</th><th>Courier Name</th><th>Total Parcel</th><th>Success Parcel</th><th>Cancelled Parcel</th><th>Success Ratio (%)</th></tr></thead><tbody>';
      d.rows.forEach(r => {
        html += '<tr><td><img src="' + courierLogo(r.name) + '" alt="' + r.name + '" style="height:28px"></td><td class="fw-semibold">' + r.name + '</td><td>' + r.total + '</td><td class="text-success">' + r.success + '</td><td class="text-danger">' + r.cancelled + '</td><td>' + (r.ratio ?? 0) + '%</td></tr>';
      });
      if (d.summary) {
        html += '<tr class="fw-bold table-active"><td></td><td>Summary</td><td>' + d.summary.total + '</td><td>' + d.summary.success + '</td><td>' + d.summary.cancelled + '</td><td>' + (d.summary.ratio ?? 0) + '%</td></tr>';
      }
      html += '</tbody></table></div>';
      if (! d.rows.length && ! d.summary) {
        html = '<div class="alert alert-info mb-0">No courier history found for this number.</div>';
      }
      document.getElementById('fraudBody').innerHTML = html;
    })
    .catch(() => {
      document.getElementById('fraudBody').innerHTML = '<div class="alert alert-danger mb-0">Request failed.</div>';
    });
}
</script>
@endpush
@endsection
