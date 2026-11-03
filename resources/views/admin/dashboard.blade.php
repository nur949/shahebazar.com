@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
<div class="page-header d-print-none mb-3">
  <div class="row align-items-center">
    <div class="col">
      <h2 class="page-title">Live Dashboard</h2>
    </div>
  </div>
</div>

<div class="row row-deck row-cards mb-3">
  <div class="col-6 col-lg-3">
    <div class="card bg-primary text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" opacity=".7"><path d="M6 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/></svg>
        <div class="text-end">
          <div class="h1 m-0 text-white">{{ number_format($stats['total_orders']) }}</div>
          <div>Total Orders</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card bg-teal text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" opacity=".7"><path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9z"/><path d="M12 12l8 -4.5"/><path d="M12 12v9"/><path d="M12 12l-8 -4.5"/></svg>
        <div class="text-end">
          <div class="h1 m-0 text-white">{{ number_format($stats['today_orders']) }}</div>
          <div>Today's Orders</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card bg-azure text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" opacity=".7"><path d="M12 3l8 4.5l0 9l-8 4.5l-8 -4.5l0 -9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12l0 9"/><path d="M12 12l-8 -4.5"/></svg>
        <div class="text-end">
          <div class="h1 m-0 text-white">{{ number_format($stats['products']) }}</div>
          <div>Products</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card bg-yellow text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" opacity=".7"><path d="M9 7m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg>
        <div class="text-end">
          <div class="h1 m-0 text-white">{{ number_format($stats['customers']) }}</div>
          <div>Customers</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row row-deck row-cards mb-3">
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Pending Orders</div>
      <div class="h2 mb-0 text-warning"><a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="text-reset">{{ number_format($stats['pending_orders']) }}</a></div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Today's Sales</div>
      <div class="h2 mb-0 text-success">{{ bdt($stats['today_sales']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">This Month</div>
      <div class="h2 mb-0 text-primary">{{ bdt($stats['month_sales']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Total Sales</div>
      <div class="h2 mb-0">{{ bdt($stats['total_sales']) }}</div>
    </div></div>
  </div>
</div>

@if($chart->isNotEmpty())
<div class="card mb-3">
  <div class="card-header"><h3 class="card-title">Last 14 Days: Orders &amp; Sales</h3></div>
  <div class="card-body"><div id="salesChart"></div></div>
</div>
@endif

<div class="row row-deck row-cards">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Latest 7 Orders</h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Invoice</th><th>Amount</th><th>Customer</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($latestOrders as $order)
              <tr>
                <td><a href="{{ route('admin.orders.show', $order) }}" class="badge bg-blue-lt">{{ $order->order_number }}</a></td>
                <td class="text-success fw-bold">{{ bdt($order->total) }}</td>
                <td>{{ $order->customer_name }}</td>
                <td><span class="badge bg-{{ $order->status_color }}-lt">{{ $order->status_label }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-secondary">No orders yet</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Latest Customers</h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Name</th><th>Phone</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($latestCustomers as $customer)
              <tr>
                <td><a href="{{ route('admin.resource.edit', ['customers', $customer->id]) }}">{{ $customer->name }}</a></td>
                <td>{{ $customer->phone }}</td>
                <td>{{ $customer->created_at->format('d-m-Y') }}</td>
                <td><span class="badge bg-{{ $customer->is_active ? 'green' : 'red' }}-lt">{{ $customer->is_active ? 'Active' : 'Blocked' }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-secondary">No customers yet</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@if($lowStock->isNotEmpty())
<div class="card mt-3">
  <div class="card-header"><h3 class="card-title">Low or out of stock</h3></div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead><tr><th>Product</th><th>Stock</th><th class="w-1"></th></tr></thead>
      <tbody>
        @foreach($lowStock as $p)
          <tr>
            <td>{{ $p->name }}</td>
            <td><span class="badge bg-{{ $p->stock > 0 ? 'orange' : 'red' }}-lt">{{ $p->stock }}</span></td>
            <td><a href="{{ route('admin.resource.edit', ['products', $p->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif
@endsection

@push('scripts')
@if($chart->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script>
new ApexCharts(document.getElementById('salesChart'), {
  chart: { type: 'area', height: 260, toolbar: { show: false } },
  series: [
    { name: 'Sales', data: {{ $chart->pluck('sales')->map(fn($v) => (float) $v) }} },
    { name: 'Orders', data: {{ $chart->pluck('orders') }} },
  ],
  xaxis: { categories: {!! json_encode($chart->pluck('d')) !!} },
  colors: ['#0e9f6e', '#3f83f8'],
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2 },
}).render();
</script>
@endif
@endpush
