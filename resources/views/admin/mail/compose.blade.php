@extends('admin.mail.shell')
@section('title', $heading)

@section('mail')
<header class="mail-pane-head">
    <div class="mail-pane-heading"><h1>{{ $heading }}</h1></div>
</header>

<form method="POST" action="{{ route('admin.mail.send') }}" enctype="multipart/form-data" class="mail-form">
    @csrf
    <input type="hidden" name="in_reply_to" value="{{ old('in_reply_to', $draft['in_reply_to']) }}">
    <input type="hidden" name="references" value="{{ old('references', $draft['references']) }}">

    <div class="mail-field">
        <label for="mailbox_id">From</label>
        <select class="form-select mail-input" id="mailbox_id" name="mailbox_id" required>
            @foreach ($mailboxes as $box)
                <option value="{{ $box->id }}" @selected((int) old('mailbox_id', $mailbox->id) === $box->id)>{{ $box->name }} ({{ $box->address }})</option>
            @endforeach
        </select>
    </div>
    <div class="mail-field">
        <label for="to">To</label>
        <input class="form-control mail-input" id="to" name="to" required maxlength="2000" value="{{ old('to', $draft['to']) }}" autocomplete="email" inputmode="email" placeholder="Separate several addresses with commas">
    </div>
    <div class="mail-field">
        <label for="cc">Cc</label>
        <input class="form-control mail-input" id="cc" name="cc" maxlength="2000" value="{{ old('cc', $draft['cc']) }}" inputmode="email">
    </div>
    <div class="mail-field">
        <label for="subject">Subject</label>
        <input class="form-control mail-input" id="subject" name="subject" required maxlength="200" value="{{ old('subject', $draft['subject']) }}">
    </div>
    <div class="mail-field-body">
        <label class="visually-hidden" for="body">Message</label>
        <textarea class="form-control mail-input mail-compose-body" id="body" name="body" required maxlength="100000">{{ old('body', $draft['body']) }}</textarea>
    </div>
    <div class="mail-field mail-field-files">
        <label for="attachments">{!! icon('paperclip') !!}<span class="visually-hidden">Attachments</span></label>
        <div>
            <input class="form-control mail-input" type="file" id="attachments" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip">
            <div class="form-hint">Up to 5 files, 10 MB each.</div>
        </div>
    </div>
    <div class="mail-form-actions">
        <button class="btn btn-primary">{!! icon('send') !!} Send mail</button>
        <a href="{{ route('admin.mail.folder', $mailbox) }}" class="btn btn-ghost-secondary">Discard</a>
    </div>
</form>
@endsection
