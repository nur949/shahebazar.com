@extends('admin.layout')

@section('title', 'Product Customers')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col">
      <h2 class="page-title">Product Wise Customers</h2>
      <div class="text-secondary">Pick a product to see every customer who ordered it, call or WhatsApp them directly.</div>
    </div>
    @if($product && $customers && $customers->total())
      <div class="col-auto">
        <a href="{{ route('admin.product-customers.export', ['product_id' => $product->id, 'status' => $status]) }}" class="btn btn-success">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/><path d="M12 17v-6"/><path d="M9.5 14.5l2.5 2.5l2.5 -2.5"/></svg>
          Download Excel
        </a>
      </div>
    @endif
  </div>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Product</label>
        <select name="product_id" class="form-select" onchange="this.form.submit()">
          <option value="">Select a product...</option>
          @foreach($products as $p)
            <option value="{{ $p->id }}" {{ (string) $productId === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Order Status</label>
        <select name="status" class="form-select">
          <option value="">All statuses</option>
          @foreach(\App\Models\Order::STATUSES as $s => $sLabel)
            <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ $sLabel }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <button class="btn btn-primary w-100">Filter</button>
      </div>
    </form>
  </div>
</div>

@if($product)
<div class="card">
  <div class="card-header">
    <h3 class="card-title">{{ $product->name }}</h3>
    <div class="card-actions">
      <span class="badge bg-purple-lt">{{ $customers->total() }} customer(s)</span>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead>
        <tr><th class="w-1">SL</th><th>Customer</th><th>Contact</th><th>Address</th><th>Qty</th><th>Orders</th><th>Total Spent</th><th>Last Order</th><th>Status</th></tr>
      </thead>
      <tbody>
        @forelse($customers as $i => $row)
          <tr>
            <td>{{ ($customers->firstItem() ?? 1) + $i }}</td>
            <td>
              <span class="avatar avatar-sm bg-indigo-lt me-2">{{ strtoupper(mb_substr($row->name, 0, 2)) }}</span>
              <strong>{{ $row->name }}</strong>
            </td>
            <td>
              <div class="d-flex align-items-center gap-2 flex-nowrap">
                <span>{{ $row->phone }}</span>
                <a href="tel:{{ $row->phone }}" class="btn btn-sm btn-azure" title="Call">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/></svg>
                </a>
                <a href="https://wa.me/{{ \App\Http\Controllers\Admin\ProductCustomerController::waNumber($row->phone) }}?text={{ urlencode('আসসালামু আলাইকুম '.$row->name.'! '.setting('site_name').' থেকে বলছি, আপনি "'.$product->name.'" অর্ডার করেছিলেন।') }}" target="_blank" rel="noopener" class="btn btn-sm btn-success" title="WhatsApp">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9"/><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1"/></svg>
                </a>
              </div>
            </td>
            <td class="text-secondary" style="max-width:200px">{{ Str::limit($row->address, 50) }}</td>
            <td class="fw-bold">{{ $row->qty }}</td>
            <td>{{ $row->orders_count }}</td>
            <td class="fw-bold text-success">{{ bdt($row->spent) }}</td>
            <td class="text-secondary">{{ \Carbon\Carbon::parse($row->last_order)->format('d M Y, h:i A') }}</td>
            <td><span class="badge bg-secondary-lt">{{ ucfirst($row->last_status) }}</span></td>
          </tr>
        @empty
          <tr><td colspan="9" class="text-center text-secondary py-4">No customers ordered this product{{ $status ? ' with status '.$status : '' }}.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $customers->links() }}</div>
</div>
@else
  <div class="card"><div class="card-body text-center text-secondary py-5">Select a product above to load its customer list.</div></div>
@endif
@endsection
