@extends('admin.mail.shell')
@section('title', $message['subject'] ?: '(no subject)')

@php
    $people = fn (array $list) => collect($list)->map(fn ($p) => $p['name'] ? "{$p['name']} <{$p['email']}>" : $p['email'])->implode(', ');
    $sender = $message['from'][0] ?? ['name' => '', 'email' => ''];
    $senderName = $sender['name'] ?: ($sender['email'] ?: 'Unknown sender');
@endphp

@section('mail')
<div class="mail-toolbar">
    <a href="{{ route('admin.mail.folder', [$mailbox, $folder]) }}" class="btn btn-ghost-secondary">{!! icon('arrow-left') !!} {{ $folders[$folder]['label'] }}</a>
    <div class="mail-toolbar-actions">
        <a href="{{ route('admin.mail.compose', [$mailbox, 'folder' => $folder, 'uid' => $message['uid'], 'mode' => 'reply']) }}" class="btn btn-primary">{!! icon('reply') !!} Reply</a>
        <a href="{{ route('admin.mail.compose', [$mailbox, 'folder' => $folder, 'uid' => $message['uid'], 'mode' => 'forward']) }}" class="btn btn-outline-secondary">{!! icon('forward') !!} Forward</a>
        @if ($folder === 'spam' || $folder === 'trash')
            <form method="POST" action="{{ route('admin.mail.move', [$mailbox, $folder, $message['uid']]) }}">
                @csrf <input type="hidden" name="target" value="inbox">
                <button class="btn btn-outline-secondary">{!! icon('inbox') !!} {{ $folder === 'spam' ? 'Not spam' : 'Move to Inbox' }}</button>
            </form>
        @endif
        @if ($folder === 'trash')
            <form method="POST" action="{{ route('admin.mail.destroy', [$mailbox, $message['uid']]) }}" data-confirm="Delete this mail for good? This cannot be undone.">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger">{!! icon('trash') !!} Delete for good</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.mail.move', [$mailbox, $folder, $message['uid']]) }}">
                @csrf <input type="hidden" name="target" value="trash">
                <button class="btn btn-outline-danger">{!! icon('trash') !!} Trash</button>
            </form>
        @endif
    </div>
</div>

<article class="mail-read">
    <h1 class="mail-read-subject">{{ $message['subject'] ?: '(no subject)' }}</h1>

    <div class="mail-read-sender">
        <span class="mail-avatar mail-avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($senderName, 0, 1)) }}</span>
        <div class="mail-read-people">
            <div class="mail-read-name">
                <strong>{{ $senderName }}</strong>
                @if ($sender['name'])<span>{{ $sender['email'] }}</span>@endif
            </div>
            <div class="mail-read-line">To: {{ $people($message['to']) }}</div>
            @if ($message['cc'])<div class="mail-read-line">Cc: {{ $people($message['cc']) }}</div>@endif
        </div>
        @if ($message['date'])<time class="mail-read-date">{{ dhaka_time($message['date']) }}</time>@endif
    </div>

    <div class="mail-read-body">
        @if ($document)
            @if ($hasImages && ! $showImages)
                <p class="mail-images-note">{!! icon('image') !!} <span>Images are hidden so the sender cannot tell you opened this. <a href="{{ request()->fullUrlWithQuery(['images' => 1]) }}">Show images</a></span></p>
            @endif
            <iframe class="mail-body" title="Mail content" data-mail-body sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" srcdoc="{{ $document }}"></iframe>
        @else
            <pre class="mail-text">{{ $message['text'] ?: 'This mail has no text.' }}</pre>
        @endif
    </div>

    @if ($message['attachments'])
        <div class="mail-attachments">
            <h2>{{ count($message['attachments']) }} {{ \Illuminate\Support\Str::plural('attachment', count($message['attachments'])) }}</h2>
            <div class="mail-attachment-grid">
                @foreach ($message['attachments'] as $file)
                    <a class="mail-attachment" href="{{ route('admin.mail.attachment', [$mailbox, $folder, $message['uid'], $file['number']]) }}">
                        {!! icon('paperclip') !!}
                        <span class="mail-attachment-name">{{ $file['filename'] }}<small>{{ number_format($file['size'] / 1024) }} KB</small></span>
                        {!! icon('download') !!}
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</article>
@endsection
