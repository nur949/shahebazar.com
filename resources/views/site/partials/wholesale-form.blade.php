<div class="wholesale-form">
    <h2 class="title-md">Request a wholesale quote</h2>
    <p>Send your product list and quantities. Our team will reply with a wholesale price.</p>
    @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
    <form method="POST" action="{{ route('wholesale.submit') }}" class="form-grid" x-data="ajaxForm" x-on:submit.prevent="submit">
        @csrf
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="field">
            <label for="w-name">Name *</label>
            <input class="input @error('name') is-invalid @enderror" id="w-name" name="name" value="{{ old('name') }}" required>
            <div class="error" data-error-for="name">@error('name'){{ $message }}@enderror</div>
        </div>
        <div class="field">
            <label for="w-business">Business name</label>
            <input class="input @error('business') is-invalid @enderror" id="w-business" name="business" value="{{ old('business') }}">
            <div class="error" data-error-for="business">@error('business'){{ $message }}@enderror</div>
        </div>
        <div class="field">
            <label for="w-phone">Phone *</label>
            <input class="input @error('phone') is-invalid @enderror" id="w-phone" name="phone" value="{{ old('phone') }}" required inputmode="tel">
            <div class="error" data-error-for="phone">@error('phone'){{ $message }}@enderror</div>
        </div>
        <div class="field">
            <label for="w-email">Email</label>
            <input class="input @error('email') is-invalid @enderror" id="w-email" type="email" name="email" value="{{ old('email') }}">
            <div class="error" data-error-for="email">@error('email'){{ $message }}@enderror</div>
        </div>
        <div class="field full">
            <label for="w-items">Products and quantities *</label>
            <textarea class="textarea @error('items') is-invalid @enderror" id="w-items" name="items" rows="5" placeholder="e.g. Sugar 50 kg, Soyabean oil 20 litre, Rice 100 kg" required>{{ old('items') }}</textarea>
            <div class="error" data-error-for="items">@error('items'){{ $message }}@enderror</div>
        </div>
        <div class="full"><p class="form-ok" x-show="hasMessage" x-text="message" style="display:none"></p><button class="btn" x-bind:class="btnClass">Send request {!! icon('send', 'icon icon-end') !!}</button></div>
    </form>
</div>
