@extends('admin.layout')

@section('title', 'Call Center')

@section('content')
<div class="page-header mb-3">
  <div class="row align-items-center">
    <div class="col">
      <h2 class="page-title">Call Center Analytics</h2>
      <div class="text-secondary">Randomly distribute pending orders to call agents and track confirmation performance.</div>
    </div>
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
  <div class="col-6 col-lg">
    <div class="card"><div class="card-body">
      <div class="subheader">Pending</div>
      <div class="h1 mb-0">{{ number_format($stats['pending']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg">
    <div class="card"><div class="card-body">
      <div class="subheader">Assigned Pending</div>
      <div class="h1 mb-0 text-warning">{{ number_format($stats['assigned_pending']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg">
    <div class="card"><div class="card-body">
      <div class="subheader">Hold</div>
      <div class="h1 mb-0">{{ number_format($stats['hold']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg">
    <div class="card"><div class="card-body">
      <div class="subheader">Assigned Hold</div>
      <div class="h1 mb-0 text-orange">{{ number_format($stats['assigned_hold']) }}</div>
    </div></div>
  </div>
  <div class="col-6 col-lg">
    <div class="card"><div class="card-body">
      <div class="subheader">Active Agents</div>
      <div class="h1 mb-0 text-success">{{ number_format($stats['active_agents']) }}</div>
    </div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
      <li class="nav-item"><a href="#tab-assignments" class="nav-link active" data-bs-toggle="tab">Order Assignments</a></li>
      <li class="nav-item"><a href="#tab-performance" class="nav-link" data-bs-toggle="tab">Agent Performance</a></li>
      @if($canAssign)
        <li class="nav-item"><a href="#tab-assign" class="nav-link" data-bs-toggle="tab">Assign Order</a></li>
        <li class="nav-item"><a href="#tab-unassign" class="nav-link" data-bs-toggle="tab">Unassign Order</a></li>
      @endif
    </ul>
  </div>
  <div class="card-body">
    <div class="tab-content">

      <div class="tab-pane active show" id="tab-assignments">
        <h3 class="mb-1">Order Assignment Distribution</h3>
        <div class="text-secondary mb-3">Stacked breakdown with efficiency trend line ({{ $from }} to {{ $to }}, by assignment date)</div>
        @if($summary->isEmpty())
          <div class="alert alert-info">No call agents found. Create users with a role that has the <strong>callcenter</strong> or <strong>orders</strong> module.</div>
        @else
          <div id="assignChart"></div>
        @endif

        <h3 class="mt-4 mb-1">Assignment Summary</h3>
        <div class="text-secondary mb-2">{{ $summary->count() }} agents</div>
        <div class="table-responsive">
          <table class="table table-vcenter">
            <thead><tr><th>Agent</th><th>Approved</th><th>Pending</th><th>Hold</th><th>Cancelled</th><th>Returned</th><th>Total</th><th>Efficiency</th></tr></thead>
            <tbody>
              @forelse($summary as $row)
                <tr>
                  <td>
                    <span class="avatar avatar-sm bg-indigo-lt me-2">{{ strtoupper(mb_substr($row['name'], 0, 2)) }}</span>
                    <strong>{{ $row['name'] }}</strong>
                  </td>
                  <td class="text-success fw-bold">{{ $row['approved'] }}</td>
                  <td>{{ $row['pending'] }}</td>
                  <td>{{ $row['hold'] }}</td>
                  <td class="text-danger">{{ $row['cancelled'] }}</td>
                  <td>{{ $row['returned'] }}</td>
                  <td class="fw-bold">{{ $row['total'] }}</td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div class="progress" style="width:80px;height:8px">
                        <div class="progress-bar bg-{{ $row['efficiency'] >= 70 ? 'success' : ($row['efficiency'] >= 40 ? 'warning' : 'danger') }}" style="width:{{ $row['efficiency'] }}%"></div>
                      </div>
                      <span class="fw-bold">{{ $row['efficiency'] }}%</span>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">No agents</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-pane" id="tab-performance">
        <h3 class="mb-3">Agent Performance ({{ $from }} to {{ $to }})</h3>
        <div class="row row-cards">
          @forelse($summary as $row)
            <div class="col-md-6 col-lg-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="avatar bg-indigo text-white fw-bold">{{ strtoupper(mb_substr($row['name'], 0, 2)) }}</span>
                    <div>
                      <strong>{{ $row['name'] }}</strong>
                      <div class="text-secondary small">{{ $row['total'] }} orders assigned</div>
                    </div>
                    <span class="ms-auto h2 mb-0 text-{{ $row['efficiency'] >= 70 ? 'success' : ($row['efficiency'] >= 40 ? 'warning' : 'danger') }}">{{ $row['efficiency'] }}%</span>
                  </div>
                  <div class="progress mb-3" style="height:8px">
                    <div class="progress-bar bg-success" style="width:{{ $row['efficiency'] }}%"></div>
                  </div>
                  <div class="row text-center">
                    <div class="col"><div class="text-success fw-bold">{{ $row['approved'] }}</div><div class="text-secondary small">Approved</div></div>
                    <div class="col"><div class="fw-bold">{{ $row['pending'] }}</div><div class="text-secondary small">Pending</div></div>
                    <div class="col"><div class="text-danger fw-bold">{{ $row['cancelled'] }}</div><div class="text-secondary small">Cancelled</div></div>
                  </div>
                  <a href="{{ route('admin.orders.index') }}?q=&status=" class="d-none"></a>
                </div>
              </div>
            </div>
          @empty
            <p class="text-secondary">No agents to show.</p>
          @endforelse
        </div>
      </div>

      @if($canAssign)
      <div class="tab-pane" id="tab-assign">
        <h3 class="mb-1">Assign Orders Randomly</h3>
        <div class="text-secondary mb-3">Picks unassigned pending orders at random and distributes them evenly among the selected agents. {{ $stats['pending'] }} unassigned pending order(s) available.</div>
        <form action="{{ route('admin.call-center.assign') }}" method="POST" class="row g-3" style="max-width:640px">
          @csrf
          <div class="col-12">
            <label class="form-label required">Agents</label>
            @forelse($agents as $agent)
              <label class="form-check">
                <input type="checkbox" name="agent_ids[]" value="{{ $agent->id }}" class="form-check-input" checked>
                <span class="form-check-label">{{ $agent->name }} <span class="text-secondary">({{ $agent->role->name ?? '' }})</span></span>
              </label>
            @empty
              <p class="text-secondary">No call agents available.</p>
            @endforelse
          </div>
          <div class="col-md-5">
            <label class="form-label required">How many orders to distribute</label>
            <input type="number" name="quantity" value="{{ min(50, max(1, $stats['pending'])) }}" min="1" max="500" class="form-control" required>
          </div>
          <div class="col-12">
            <button class="btn btn-primary" {{ $agents->isEmpty() ? 'disabled' : '' }}>Distribute Randomly</button>
          </div>
        </form>
      </div>

      <div class="tab-pane" id="tab-unassign">
        <h3 class="mb-1">Unassign Orders</h3>
        <div class="text-secondary mb-3">Remove assignments from one agent or from everyone. Optionally limit to still-pending orders only.</div>
        <form action="{{ route('admin.call-center.unassign') }}" method="POST" class="row g-3" style="max-width:640px" onsubmit="return confirm('Unassign these orders?')">
          @csrf
          <div class="col-md-6">
            <label class="form-label">Agent</label>
            <select name="agent_id" class="form-select">
              <option value="">All agents</option>
              @foreach($agents as $agent)
                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12">
            <label class="form-check">
              <input type="checkbox" name="only_pending" value="1" class="form-check-input" checked>
              <span class="form-check-label">Only unassign orders still in pending status</span>
            </label>
          </div>
          <div class="col-12">
            <button class="btn btn-danger">Unassign</button>
          </div>
        </form>
      </div>
      @endif

    </div>
  </div>
</div>
@endsection

@push('scripts')
@if($summary->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script>
const AGENTS = {!! json_encode($summary->pluck('name')) !!};
new ApexCharts(document.getElementById('assignChart'), {
  chart: { type: 'line', height: 340, stacked: true, toolbar: { show: false } },
  series: [
    { name: 'Approved', type: 'column', data: {!! json_encode($summary->pluck('approved')) !!} },
    { name: 'Pending', type: 'column', data: {!! json_encode($summary->pluck('pending')) !!} },
    { name: 'Hold', type: 'column', data: {!! json_encode($summary->pluck('hold')) !!} },
    { name: 'Cancelled', type: 'column', data: {!! json_encode($summary->pluck('cancelled')) !!} },
    { name: 'Returned', type: 'column', data: {!! json_encode($summary->pluck('returned')) !!} },
    { name: 'Efficiency', type: 'line', data: {!! json_encode($summary->pluck('efficiency')) !!} },
  ],
  xaxis: { categories: AGENTS },
  yaxis: [
    { seriesName: 'Approved', title: { text: 'Orders' } },
    { seriesName: 'Approved', show: false },
    { seriesName: 'Approved', show: false },
    { seriesName: 'Approved', show: false },
    { seriesName: 'Approved', show: false },
    { opposite: true, max: 100, min: 0, title: { text: 'Efficiency %' } },
  ],
  colors: ['#0e9f6e', '#f59e0b', '#ff5a1f', '#e02424', '#eab308', '#3f83f8'],
  stroke: { width: [0, 0, 0, 0, 0, 3], curve: 'smooth' },
  dataLabels: { enabled: false },
  legend: { position: 'bottom' },
}).render();
</script>
@endif
@endpush
