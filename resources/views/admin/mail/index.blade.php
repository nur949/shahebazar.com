@extends('admin.mail.shell')
@section('title', $folders[$folder]['label'].' | '.$mailbox->address)

@section('mail')
<header class="mail-pane-head">
    <div class="mail-pane-heading">
        <h1>{{ $folders[$folder]['label'] }}</h1>
        <span>{{ $mailbox->address }}</span>
    </div>
    <form method="GET" class="mail-search" role="search">
        <label class="visually-hidden" for="mail-search">Search {{ strtolower($folders[$folder]['label']) }}</label>
        {!! icon('search') !!}
        <input type="search" id="mail-search" name="q" value="{{ request('q') }}" class="form-control mail-input" placeholder="Search {{ strtolower($folders[$folder]['label']) }}">
    </form>
</header>

@if ($error)
    <div class="mail-empty text-danger" role="alert">
        {!! icon('alert') !!}
        <p>{{ $error }}</p>
    </div>
@else
    <div class="mail-list">
        @forelse ($messages as $m)
            @php $person = ($folder === 'sent' ? $m['to'] : $m['from']) ?: 'Unknown sender'; @endphp
            <a class="mail-row {{ $m['seen'] ? '' : 'is-unread' }}" href="{{ route('admin.mail.show', [$mailbox, $folder, $m['uid']]) }}">
                <span class="mail-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($person, 0, 1)) }}</span>
                <span class="mail-row-from">@unless ($m['seen'])<span class="visually-hidden">Unread: </span>@endunless{{ $person }}</span>
                <span class="mail-row-subject">{{ $m['subject'] ?: '(no subject)' }}</span>
                <time class="mail-row-date">{{ $m['date'] ? dhaka_time($m['date']) : '' }}</time>
            </a>
        @empty
            <div class="mail-empty">
                {!! icon(request('q') ? 'search' : $folders[$folder]['icon']) !!}
                <p>{{ request('q') ? 'Nothing matches that search.' : 'No mail in '.strtolower($folders[$folder]['label']).'.' }}</p>
            </div>
        @endforelse
    </div>
@endif

@if ($messages->hasPages())
    <div class="mail-pane-foot">{{ $messages->links() }}</div>
@endif
@endsection
