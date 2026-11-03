@extends('admin.layout')

@section('title', 'Reports')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col"><h2 class="page-title">Sales Reports</h2></div>
    <div class="col-auto">
      <form class="d-flex gap-2 align-items-center">
        <input type="date" name="from" value="{{ $from }}" class="form-control">
        <span>to</span>
        <input type="date" name="to" value="{{ $to }}" class="form-control">
        <button class="btn btn-primary">Apply</button>
      </form>
    </div>
  </div>
</div>

<div class="row row-deck row-cards mb-3">
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Orders</div>
      <div class="h2 mb-0">{{ number_format($summary['orders']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Sales</div>
      <div class="h2 mb-0 text-success">{{ bdt($summary['sales']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Delivered</div>
      <div class="h2 mb-0 text-primary">{{ number_format($summary['delivered']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card"><div class="card-body">
      <div class="subheader">Cancelled</div>
      <div class="h2 mb-0 text-danger">{{ number_format($summary['cancelled']) }}</div>
    </div></div>
  </div>
</div>

<div class="row row-cards">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Daily Breakdown</h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Date</th><th>Orders</th><th class="text-end">Sales</th></tr></thead>
          <tbody>
            @forelse($daily as $day)
              <tr>
                <td>{{ \Carbon\Carbon::parse($day->d)->format('d M Y') }}</td>
                <td>{{ $day->orders }}</td>
                <td class="text-end fw-bold">{{ bdt($day->sales) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-secondary py-4">No data in range</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Top 10 Products</h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Product</th><th>Sold</th><th class="text-end">Revenue</th></tr></thead>
          <tbody>
            @forelse($topProducts as $top)
              <tr>
                <td>{{ Str::limit($top->product_name, 35) }}</td>
                <td>{{ $top->sold }}</td>
                <td class="text-end fw-bold">{{ bdt($top->revenue) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-secondary py-4">No sales in range</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
