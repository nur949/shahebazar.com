<h2 class="title-md">Your wholesale order</h2>
@if ($totals['lines']->isEmpty())
    <p class="muted">No items yet. Add products above with their minimum quantity.</p>
@else
    <div class="table-wrap">
        <table class="ws-table">
            <thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th>Total</th><th></th></tr></thead>
            <tbody>
            @foreach ($totals['lines'] as $line)
                <tr>
                    <td data-label="Product"><a href="{{ route('product', $line->product->slug) }}">{{ $line->product->name }}</a><small>Min {{ $line->min }}</small></td>
                    <td data-label="Unit price">{{ money($line->price) }}</td>
                    <td data-label="Quantity">
                        <form method="POST" action="{{ route('wholesale.cart.update') }}" class="ws-qty" data-ws>
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $line->product->id }}">
                            <input type="number" name="qty" class="input" value="{{ $line->qty }}" min="{{ $line->min }}" inputmode="numeric" aria-label="Quantity" data-ws-auto>
                            <button type="submit" class="btn btn-outline btn-sm">Update</button>
                        </form>
                    </td>
                    <td data-label="Total"><strong>{{ money($line->total) }}</strong></td>
                    <td>
                        <form method="POST" action="{{ route('wholesale.cart.remove') }}" data-ws>
                            @csrf<input type="hidden" name="product_id" value="{{ $line->product->id }}">
                            <button type="submit" class="link-btn" aria-label="Remove">{!! icon('x') !!}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="ws-checkout">
        <div class="ws-sum">
            <div class="sum-row"><span>Subtotal</span><span>{{ money($totals['subtotal']) }}</span></div>
            <div class="sum-row"><span>Delivery</span><span>{{ $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' }}</span></div>
            <div class="sum-row total"><span>Total</span><span>{{ money($totals['total']) }}</span></div>
            <p class="muted small">Cash on delivery. Our team will confirm the order before dispatch.</p>
        </div>
        <form method="POST" action="{{ route('wholesale.order') }}" class="form-grid">
            @csrf
            <div class="field"><label for="o-name">Name *</label><input class="input @error('customer_name') is-invalid @enderror" id="o-name" name="customer_name" value="{{ old('customer_name') }}" required><div class="error">@error('customer_name'){{ $message }}@enderror</div></div>
            <div class="field"><label for="o-business">Business name</label><input class="input" id="o-business" name="business" value="{{ old('business') }}"></div>
            <div class="field"><label for="o-phone">Phone *</label><input class="input @error('phone') is-invalid @enderror" id="o-phone" name="phone" value="{{ old('phone') }}" required inputmode="tel"><div class="error">@error('phone'){{ $message }}@enderror</div></div>
            <div class="field"><label for="o-email">Email</label><input class="input" id="o-email" type="email" name="email" value="{{ old('email') }}"></div>
            <div class="field full"><label for="o-address">Delivery address *</label><input class="input @error('address') is-invalid @enderror" id="o-address" name="address" value="{{ old('address') }}" required><div class="error">@error('address'){{ $message }}@enderror</div></div>
            <div class="field"><label for="o-city">City / area</label><input class="input" id="o-city" name="city" value="{{ old('city') }}"></div>
            <div class="field"><label for="o-area">Delivery zone</label><select class="input" id="o-area" name="area"><option value="inside" @selected(old('area')==='inside')>Inside Dhaka</option><option value="outside" @selected(old('area')==='outside')>Outside Dhaka</option></select></div>
            <div class="field full"><label for="o-note">Order note</label><textarea class="textarea" id="o-note" name="note" rows="2">{{ old('note') }}</textarea></div>
            <div class="full"><button type="submit" class="btn btn-block">{!! icon('check') !!} Place wholesale order</button></div>
        </form>
    </div>
@endif
