@extends('admin.layout')
@section('title', $message->subject ?: 'Message from '.$message->name)
@section('pretitle', 'Messages')
@section('actions')
    <a href="{{ route('admin.messages.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
    <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Your enquiry')) }}" class="btn btn-primary">{!! icon('mail') !!} Reply</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card"><div class="card-body" style="white-space:pre-line">{{ $message->message }}</div></div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="form-section-title">Sender</div>
                <div class="h3 mb-1">{{ $message->name }}</div>
                <div class="d-grid gap-1 small">
                    @if ($message->company)<span>{{ $message->company }}</span>@endif
                    <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
                    @if ($message->phone)<a href="tel:{{ $message->phone }}">{{ $message->phone }}</a>@endif
                    <span class="text-secondary">Received {{ dhaka_time($message->created_at) }}</span>
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Delete this message?">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger w-100 justify-content-center">{!! icon('trash') !!} Delete message</button>
        </form>
    </div>
</div>
@endsection
