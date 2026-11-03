@extends('admin.layout')
@section('title', 'Order '.$order->order_number)
@section('pretitle', 'Placed '.dhaka_time($order->created_at))
@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} All orders</a>
    @if (auth()->user()->hasPerm('orders-invoice-print'))
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-outline-primary">{!! icon('printer') !!} Print invoice</a>
    @endif
    @if (auth()->user()->hasPerm('orders-delete'))
        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Delete this order? Stock will be returned. This cannot be undone.">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">{!! icon('trash') !!} Delete</button>
        </form>
    @endif
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Items</h3>
                <div class="card-actions"><span class="badge bg-{{ $order->status_color }}-lt fs-5">{{ $order->status_label }}</span></div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th colspan="2">Product</th><th>Price</th><th>Qty</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="w-1">
                                @if ($item->image)<img src="{{ media($item->image) }}" class="order-item-thumb" alt="">@endif
                            </td>
                            <td>
                                @if ($item->product)
                                    <a href="{{ route('admin.resource.edit', ['products', $item->product_id]) }}" class="fw-medium text-reset">{{ $item->name }}</a>
                                @else
                                    <span class="fw-medium">{{ $item->name }}</span>
                                @endif
                                <div class="small text-secondary">
                                    {{ collect([$item->sku ? 'SKU '.$item->sku : null, $item->variant, $item->color])->filter()->implode(' / ') }}
                                </div>
                            </td>
                            <td class="text-nowrap">{{ money($item->price) }}</td>
                            <td>{{ $item->qty }}</td>
                            <td class="text-end text-nowrap">{{ money($item->total) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr><td colspan="4" class="text-end text-secondary">Subtotal</td><td class="text-end">{{ money($order->subtotal) }}</td></tr>
                    @if ($order->bulk_discount > 0)
                        <tr><td colspan="4" class="text-end text-secondary">Buy more discount</td><td class="text-end text-green">- {{ money($order->bulk_discount) }}</td></tr>
                    @endif
                    @if ($order->discount > 0)
                        <tr><td colspan="4" class="text-end text-secondary">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</td><td class="text-end text-green">- {{ money($order->discount) }}</td></tr>
                    @endif
                    <tr><td colspan="4" class="text-end text-secondary">Delivery ({{ $order->area === 'outside' ? 'outside Dhaka' : 'inside Dhaka' }})</td><td class="text-end">{{ money($order->shipping) }}</td></tr>
                    <tr><td colspan="4" class="text-end fw-bold">Total</td><td class="text-end fw-bold fs-3">{{ money($order->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card">
            @csrf @method('PUT')
            <div class="card-header"><h3 class="card-title">Update order</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Order status</label>
                        <select name="status" class="form-select" @disabled(! auth()->user()->hasPerm('orders-status-change'))>
                            @foreach (\App\Models\Order::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-hint">Cancelling or returning puts the stock back automatically.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment status</label>
                        @unless (auth()->user()->hasPerm('orders-status-change'))<input type="hidden" name="status" value="{{ $order->status }}">@endunless
                        <select name="payment_status" class="form-select" @disabled(! auth()->user()->hasPerm('orders-status-change'))>
                            @foreach (['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded'] as $key => $label)
                                <option value="{{ $key }}" @selected($order->payment_status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @unless (auth()->user()->hasPerm('orders-status-change'))<input type="hidden" name="payment_status" value="{{ $order->payment_status }}">@endunless
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Note for the timeline</label>
                        <input type="text" name="note" class="form-control" placeholder="For example: Handed to courier, tracking 12345">
                        <div class="form-hint">The customer sees this note on the Track Order page.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Customer name</label>
                        <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name', $order->customer_name) }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $order->phone) }}">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Delivery address</label>
                        <textarea name="address" class="form-control" rows="2">{{ old('address', $order->address) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Private admin note</label>
                        <textarea name="admin_note" class="form-control" rows="2">{{ old('admin_note', $order->admin_note) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary">{!! icon('check') !!} Save changes</button>
            </div>
        </form>

        <div class="card mt-3" id="comments" data-comments-url="{{ route('admin.orders.comments.store', $order) }}">
            <div class="card-header"><h3 class="card-title">Call notes <span class="badge bg-azure-lt ms-1" data-comment-count>{{ $order->comments->count() }}</span></h3></div>
            <div class="card-body">
                <form class="mb-3" data-comment-form>
                    <label class="form-label">Add a note as <strong>{{ auth()->user()->name }}</strong></label>
                    <div class="input-group">
                        <input type="text" name="body" class="form-control" placeholder="For example: No answer, call again at 5 PM" maxlength="1000" required>
                        <button class="btn btn-primary" type="submit">Post</button>
                    </div>
                    <div class="text-danger small mt-1" data-comment-error></div>
                </form>
                <div data-comment-list>
                    @forelse ($order->comments as $comment)
                        <div class="comment-item">
                            <div class="d-flex justify-content-between flex-wrap gap-1">
                                <strong>{{ $comment->author_name }}</strong>
                                <span class="text-secondary small">{{ dhaka_time($comment->created_at) }}</span>
                            </div>
                            <div>{{ $comment->body }}</div>
                        </div>
                    @empty
                        <div class="text-secondary small" data-comment-empty>No notes yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="form-section-title">Customer</div>
                <div class="fw-semibold fs-3">{{ $order->customer_name }}</div>
                @if ($order->customer_id)
                    <a href="{{ route('admin.resource.edit', ['customers', $order->customer_id]) }}" class="badge bg-azure-lt mt-1">Registered customer</a>
                @else
                    <span class="badge bg-secondary-lt mt-1">Guest checkout</span>
                @endif
                <div class="mt-2 d-flex flex-column gap-1">
                    <a href="tel:{{ $order->phone }}" class="d-flex gap-2 align-items-center">{!! icon('phone') !!} {{ $order->phone }}</a>
                    <a href="https://wa.me/88{{ $order->phone }}" target="_blank" rel="noopener" class="d-flex gap-2 align-items-center">{!! icon('whatsapp') !!} WhatsApp</a>
                    @if ($order->email)<a href="mailto:{{ $order->email }}" class="d-flex gap-2 align-items-center">{!! icon('mail') !!} {{ $order->email }}</a>@endif
                </div>
                <hr class="my-3">
                <div class="form-section-title">Delivery</div>
                <div>{{ $order->address }}</div>
                <div class="text-secondary small mt-1">{{ $order->city }} {{ $order->city ? '/' : '' }} {{ $order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka' }}</div>
                @if ($order->note)
                    <div class="alert alert-info mt-3 mb-0 small"><strong>Customer note:</strong> {{ $order->note }}</div>
                @endif
                <hr class="my-3">
                <div class="form-section-title">Payment</div>
                <div class="d-flex justify-content-between"><span>{{ $order->payment_label }}</span>
                    <span class="badge {{ $order->payment_status === 'paid' ? 'bg-green-lt' : 'bg-orange-lt' }}">{{ ucfirst($order->payment_status) }}</span></div>
                @if ($order->transaction_id)
                    <div class="small mt-1">TrxID: <code>{{ $order->transaction_id }}</code></div>
                @endif
                @if ($order->sender_number)
                    <div class="small mt-1">Paid from: <code>{{ $order->sender_number }}</code></div>
                @endif
                <hr class="my-3">
                <div class="form-section-title">Device</div>
                <div class="text-secondary small">IP: {{ $order->ip ?? 'N/A' }}</div>
                <div class="text-secondary small" style="word-break:break-all">Device: {{ $order->device_id ?? 'N/A' }}</div>
                @if (auth()->user()->canSection('settings') && ($order->ip || $order->device_id))
                    <div class="btn-list mt-2">
                        @if ($order->ip)
                            <form action="{{ route('admin.blocks.store') }}" method="POST" data-confirm="Block IP {{ $order->ip }}? Every device on this IP loses checkout access.">
                                @csrf
                                <input type="hidden" name="type" value="ip">
                                <input type="hidden" name="value" value="{{ $order->ip }}">
                                <input type="hidden" name="reason" value="Blocked from order {{ $order->order_number }}">
                                <button class="btn btn-sm btn-outline-danger">Block IP</button>
                            </form>
                        @endif
                        @if ($order->device_id)
                            <form action="{{ route('admin.blocks.store') }}" method="POST" data-confirm="Block only this device? Other devices on the same IP keep access.">
                                @csrf
                                <input type="hidden" name="type" value="device">
                                <input type="hidden" name="value" value="{{ $order->device_id }}">
                                <input type="hidden" name="reason" value="Blocked from order {{ $order->order_number }}">
                                <button class="btn btn-sm btn-outline-danger">Block device</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if (auth()->user()->canSection('callcenter'))
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section-title">Assigned agent</div>
                    @if ($order->agent)
                        <div class="mb-2"><span class="badge bg-indigo-lt fs-5">{{ $order->agent->name }}</span>
                            <div class="text-secondary small mt-1">since {{ dhaka_time($order->assigned_at) }}</div>
                        </div>
                    @endif
                    @if (auth()->user()->hasPerm('callcenter-assign'))
                        <form action="{{ route('admin.call-center.assign-single', $order) }}" method="POST">
                            @csrf
                            <div class="input-group">
                                <select name="agent_id" class="form-select">
                                    <option value="">Unassigned</option>
                                    @foreach (\App\Models\User::whereNotNull('role_id')->where('is_admin', false)->orderBy('name')->get() as $agentOption)
                                        <option value="{{ $agentOption->id }}" @selected($order->assigned_to === $agentOption->id)>{{ $agentOption->name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-primary">Assign</button>
                            </div>
                        </form>
                    @elseif (! $order->agent)
                        <div class="text-secondary small">Not assigned yet.</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="card mb-3" id="courier">
            <div class="card-body">
                <div class="form-section-title">Courier</div>
                @if ($order->courier)
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold">{{ $order->courier_label }}</div>
                            @if ($order->consignment_id)<div class="small">Consignment: <code>{{ $order->consignment_id }}</code></div>@endif
                            @if ($order->tracking_code)<div class="small">Tracking: <code>{{ $order->tracking_code }}</code></div>@endif
                            @if ($order->courier_fee)<div class="small text-secondary">Courier charge {{ money($order->courier_fee) }}</div>@endif
                            <div class="small text-secondary">Booked {{ dhaka_time($order->courier_sent_at) }}</div>
                        </div>
                        @if ($order->courier_status)<span class="badge bg-azure-lt">{{ str_replace('_', ' ', $order->courier_status) }}</span>@endif
                    </div>
                    <div class="btn-list mt-3">
                        @if (in_array($order->courier, ['steadfast', 'pathao'], true) && $order->consignment_id)
                            <form method="POST" action="{{ route('admin.orders.courier.refresh', $order) }}">@csrf
                                <button class="btn btn-sm btn-outline-secondary">{!! icon('refresh') !!} Refresh status</button>
                            </form>
                        @endif
                        @if ($order->courier_tracking_url)
                            <a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">{!! icon('arrow-up-right') !!} Courier tracking</a>
                        @endif
                    </div>
                @elseif (! auth()->user()->hasPerm('orders-courier-send'))
                    <div class="text-secondary small">Not booked with a courier yet.</div>
                @else
                    @php
                        $sfReady = \App\Support\Courier\Steadfast::configured();
                        $ptReady = \App\Support\Courier\Pathao::configured();
                        $cbReady = \App\Support\Courier\Carrybee::configured();
                    @endphp
                    <div class="filter-chips mb-3" role="tablist">
                        <a href="#" class="btn active" data-courier-tab="steadfast">Steadfast</a>
                        <a href="#" class="btn" data-courier-tab="pathao">Pathao</a>
                        <a href="#" class="btn" data-courier-tab="carrybee">Carrybee</a>
                        <a href="#" class="btn" data-courier-tab="manual">Other</a>
                    </div>

                    <form method="POST" action="{{ route('admin.orders.courier', $order) }}" data-courier-pane="carrybee" class="d-none">
                        @csrf <input type="hidden" name="courier" value="carrybee">
                        @unless ($cbReady)<div class="alert alert-warning small py-2">Add the Carrybee API key in <a href="{{ route('admin.settings', 'courier') }}">Settings &gt; Courier</a>.</div>@endunless
                        <div class="small text-secondary mb-2">Cash to collect: <strong>{{ $order->payment_status === 'paid' ? money(0).' (already paid)' : money($order->total) }}</strong></div>
                        <input type="text" name="courier_note" class="form-control mb-2" placeholder="Note for the rider (optional)">
                        <button class="btn btn-primary w-100" @disabled(! $cbReady)>{!! icon('truck') !!} Book with Carrybee</button>
                    </form>

                    <form method="POST" action="{{ route('admin.orders.courier', $order) }}" data-courier-pane="steadfast">
                        @csrf <input type="hidden" name="courier" value="steadfast">
                        @unless ($sfReady)<div class="alert alert-warning small py-2">Add the Steadfast API keys in <a href="{{ route('admin.settings', 'courier') }}">Settings &gt; Courier</a>.</div>@endunless
                        <div class="small text-secondary mb-2">Cash to collect: <strong>{{ $order->payment_status === 'paid' ? money(0).' (already paid)' : money($order->total) }}</strong></div>
                        <input type="text" name="courier_note" class="form-control mb-2" placeholder="Note for the rider (optional)">
                        <button class="btn btn-primary w-100" @disabled(! $sfReady)>{!! icon('truck') !!} Book with Steadfast</button>
                    </form>

                    <form method="POST" action="{{ route('admin.orders.courier', $order) }}" data-courier-pane="pathao" class="d-none" data-pathao data-src="{{ route('admin.courier.pathao-locations') }}">
                        @csrf <input type="hidden" name="courier" value="pathao">
                        @unless ($ptReady)<div class="alert alert-warning small py-2">Add the Pathao credentials in <a href="{{ route('admin.settings', 'courier') }}">Settings &gt; Courier</a>.</div>@endunless
                        <select name="city" class="form-select mb-2" data-level="city" required><option value="">City</option></select>
                        <select name="zone" class="form-select mb-2" data-level="zone" required disabled><option value="">Zone</option></select>
                        <select name="area" class="form-select mb-2" data-level="area" disabled><option value="">Area (optional)</option></select>
                        <div class="input-group mb-2"><input type="number" name="weight" step="0.1" min="0.5" max="10" value="0.5" class="form-control" aria-label="Weight"><span class="input-group-text">kg</span></div>
                        <input type="text" name="courier_note" class="form-control mb-2" placeholder="Note for the rider (optional)">
                        <div class="small text-danger mb-2" data-pathao-error></div>
                        <button class="btn btn-primary w-100" @disabled(! $ptReady)>{!! icon('truck') !!} Book with Pathao</button>
                    </form>

                    <form method="POST" action="{{ route('admin.orders.courier', $order) }}" data-courier-pane="manual" class="d-none">
                        @csrf <input type="hidden" name="courier" value="manual">
                        <input type="text" name="manual_name" class="form-control mb-2" placeholder="Courier or rider name, for example RedX or own rider">
                        <input type="text" name="tracking_code" class="form-control mb-2" placeholder="Tracking code (optional)">
                        <button class="btn btn-primary w-100">{!! icon('check') !!} Mark as handed over</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="form-section-title">Timeline</div>
                <ul class="timeline-simple">
                    @foreach ($order->histories as $h)
                        <li>
                            <div class="fw-medium">{{ \App\Models\Order::STATUSES[$h->status] ?? $h->status }}</div>
                            @if ($h->note)<div class="small">{{ $h->note }}</div>@endif
                            <div class="small text-secondary">{{ dhaka_time($h->created_at) }}{{ $h->user ? ' by '.$h->user->name : '' }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        @if ($previous->count())
            <div class="card">
                <div class="card-body">
                    <div class="form-section-title">Other orders from this phone</div>
                    @foreach ($previous as $p)
                        <a href="{{ route('admin.orders.show', $p) }}" class="d-flex justify-content-between py-1 text-reset">
                            <span>{{ $p->order_number }}</span>
                            <span class="badge bg-{{ $p->status_color }}-lt">{{ $p->status_label }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        // Call notes: post without leaving the page.
        const box = document.getElementById('comments');
        const cform = box && box.querySelector('[data-comment-form]');
        if (cform) {
            cform.addEventListener('submit', function (e) {
                e.preventDefault();
                const input = cform.querySelector('[name=body]'), btn = cform.querySelector('button'), err = cform.querySelector('[data-comment-error]');
                if (!input.value.trim()) return;
                btn.disabled = true; err.textContent = '';
                fetch(box.dataset.commentsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ body: input.value.trim() })
                }).then(r => r.json().then(d => ({ ok: r.ok, d: d })))
                  .then(function (res) {
                      if (!res.ok || !res.d.ok) { err.textContent = res.d.message || 'Could not save the note.'; return; }
                      const empty = box.querySelector('[data-comment-empty]'); if (empty) empty.remove();
                      const item = document.createElement('div'); item.className = 'comment-item';
                      const head = document.createElement('div'); head.className = 'd-flex justify-content-between flex-wrap gap-1';
                      const who = document.createElement('strong'); who.textContent = res.d.comment.author;
                      const when = document.createElement('span'); when.className = 'text-secondary small'; when.textContent = res.d.comment.time;
                      const body = document.createElement('div'); body.textContent = res.d.comment.body;
                      head.append(who, when); item.append(head, body);
                      box.querySelector('[data-comment-list]').prepend(item);
                      box.querySelector('[data-comment-count]').textContent = res.d.count;
                      input.value = '';
                  })
                  .catch(() => { err.textContent = 'Request failed.'; })
                  .finally(() => { btn.disabled = false; });
            });
        }

        document.querySelectorAll('[data-courier-tab]').forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelectorAll('[data-courier-tab]').forEach(t => t.classList.toggle('active', t === tab));
                document.querySelectorAll('[data-courier-pane]').forEach(p => p.classList.toggle('d-none', p.dataset.courierPane !== tab.dataset.courierTab));
                if (tab.dataset.courierTab === 'pathao') loadPathao();
            });
        });

        const form = document.querySelector('[data-pathao]');
        let loaded = false;
        function fill(select, items, placeholder) {
            select.innerHTML = '';
            const first = document.createElement('option'); first.value = ''; first.textContent = placeholder; select.appendChild(first);
            items.forEach(function (it) { const o = document.createElement('option'); o.value = it.id; o.textContent = it.name; select.appendChild(o); });
            select.disabled = false;
        }
        function fetchList(query) {
            const err = form.querySelector('[data-pathao-error]');
            err.textContent = '';
            return fetch(form.dataset.src + query, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json().then(d => r.ok ? d : Promise.reject(d)))
                .catch(d => { err.textContent = (d && d.message) || 'Could not load Pathao locations.'; return []; });
        }
        function loadPathao() {
            if (!form || loaded) return;
            loaded = true;
            fetchList('').then(list => fill(form.querySelector('[data-level=city]'), list, 'City'));
        }
        if (form) {
            form.querySelector('[data-level=city]').addEventListener('change', function () {
                const zone = form.querySelector('[data-level=zone]'), area = form.querySelector('[data-level=area]');
                zone.disabled = true; area.disabled = true;
                if (this.value) fetchList('?city=' + this.value).then(list => fill(zone, list, 'Zone'));
            });
            form.querySelector('[data-level=zone]').addEventListener('change', function () {
                const area = form.querySelector('[data-level=area]');
                area.disabled = true;
                if (this.value) fetchList('?zone=' + this.value).then(list => fill(area, list, 'Area (optional)'));
            });
        }
    })();
</script>
@endpush
