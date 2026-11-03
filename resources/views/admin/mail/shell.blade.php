@extends('admin.layout')

@section('content')
<div class="mail-app">
    <aside class="mail-rail">
        <a class="btn btn-primary mail-write" href="{{ route('admin.mail.compose', $mailbox) }}">{!! icon('pen') !!} Write mail</a>

        <nav class="mail-nav" aria-label="Mailboxes">
            <div class="mail-nav-title">Mailboxes</div>
            @foreach ($mailboxes as $box)
                <a class="mail-nav-item {{ $box->id === $mailbox->id ? 'is-active' : '' }}" href="{{ route('admin.mail.folder', $box) }}" @if ($box->id === $mailbox->id) aria-current="true" @endif>
                    <span class="mail-avatar" aria-hidden="true">{{ mb_substr($box->label, 0, 1) }}</span>
                    <span class="mail-nav-text">
                        <span>{{ $box->label }}</span>
                        <small>{{ $box->address }}</small>
                    </span>
                    @if ($unread[$box->id] ?? false)<span class="mail-count">{{ $unread[$box->id] }}<span class="visually-hidden"> unread</span></span>@endif
                </a>
            @endforeach
        </nav>

        <nav class="mail-nav" aria-label="Folders">
            <div class="mail-nav-title">Folders</div>
            @foreach ($folders as $key => $folderItem)
                <a class="mail-nav-item {{ $key === $folder ? 'is-active' : '' }}" href="{{ route('admin.mail.folder', [$mailbox, $key]) }}" @if ($key === $folder) aria-current="page" @endif>
                    {!! icon($folderItem['icon']) !!}
                    <span class="mail-nav-text"><span>{{ $folderItem['label'] }}</span></span>
                </a>
            @endforeach
        </nav>

        @if (auth()->user()->is_admin)
            <a class="mail-rail-link" href="{{ route('admin.mail.accounts') }}">{!! icon('settings') !!} Mail accounts</a>
        @endif
    </aside>

    <section class="mail-pane">
        @yield('mail')
    </section>
</div>
@endsection
