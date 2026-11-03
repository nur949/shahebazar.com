@extends('admin.layout')
@section('title', 'Messages')
@section('pretitle', 'Enquiries')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-3 align-items-center" method="GET">
            <div class="input-icon" style="min-width:260px">
                <span class="input-icon-addon">{!! icon('search') !!}</span>
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search messages">
            </div>
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['filter' => null]) }}" class="btn {{ request('filter') ? '' : 'active' }}">All</a>
                <a href="{{ request()->fullUrlWithQuery(['filter' => 'unread']) }}" class="btn {{ request('filter') === 'unread' ? 'active' : '' }}">Unread</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>From</th><th>Subject</th><th>Received</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($messages as $m)
                <tr>
                    <td><a href="{{ route('admin.messages.show', $m) }}" class="{{ $m->is_read ? 'text-reset' : 'fw-bold' }}">{{ $m->name }}</a><div class="small text-secondary">{{ $m->email }}</div></td>
                    <td class="text-truncate" style="max-width:360px">{{ $m->subject ?: \Illuminate\Support\Str::limit($m->message, 70) }}</td>
                    <td class="small text-secondary">{{ dhaka_time($m->created_at) }}</td>
                    <td>@unless ($m->is_read)<span class="badge bg-warning-lt">New</span>@endunless</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-5">No messages found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($messages->hasPages())
        <div class="card-footer">{{ $messages->links() }}</div>
    @endif
</div>
@endsection
