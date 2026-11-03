<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $order->order_number }} | {{ setting('site_name', config('app.name')) }}</title>
    @if (logo_url())
        <link rel="icon" type="image/png" href="{{ logo_url() }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #12171f; --muted: #5b6470; --line: #e5e7eb; --band: #f3f4f6; }
        * { box-sizing: border-box; }
        body { font-family: Inter, "Hind Siliguri", Arial, sans-serif; color: var(--ink); background: var(--band); margin: 0; padding: 32px 16px; font-size: 14px; line-height: 1.5; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 48px; border-radius: 6px; overflow-wrap: anywhere; }
        .top, .parties, .bottom { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 24px; }
        .logo { max-height: 48px; max-width: 180px; display: block; margin-bottom: 10px; }
        .doc-title { font-size: 18px; font-weight: 600; margin: 0 0 2px; }
        .meta { color: var(--muted); }
        .meta strong { color: var(--ink); font-weight: 600; }
        .order-info { text-align: right; color: var(--muted); }
        .order-no { font-size: 18px; font-weight: 600; color: var(--ink); margin: 0 0 4px; }
        .parties { margin: 32px 0; }
        .label { font-size: 15px; font-weight: 600; margin-bottom: 4px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; min-width: 560px; border-collapse: collapse; }
        th { text-align: left; font-weight: 600; background: var(--band); padding: 10px 8px; white-space: nowrap; overflow-wrap: normal; }
        .unit { white-space: nowrap; overflow-wrap: normal; }
        td { padding: 10px 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .name { color: var(--ink); }
        .options { display: block; color: var(--muted); font-size: 12px; }
        .num { text-align: right; white-space: nowrap; }
        .qty { text-align: center; }
        .bottom { margin-top: 24px; }
        .payment-state { color: var(--muted); align-self: start; }
        .totals { margin: 0; }
        .totals div { display: flex; justify-content: space-between; gap: 16px; padding: 3px 0; }
        .totals dt, .totals dd { margin: 0; }
        .totals dd { white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totals .strong { font-weight: 700; }
        .totals .grand { font-weight: 700; font-size: 16px; margin-top: 10px; }
        .notes { margin-top: 40px; text-align: center; color: var(--muted); font-size: 12px; }
        .notes p { margin: 0 auto 8px; max-width: 65ch; }
        .credit { margin-top: 24px; text-align: center; color: var(--muted); font-size: 11px; }
        .actions { max-width: 820px; margin: 0 auto 16px; text-align: right; }
        .actions button { background: var(--ink); color: #fff; border: 0; min-height: 44px; padding: 10px 20px; border-radius: 6px; font: inherit; cursor: pointer; transition: opacity .15s; }
        .actions button:hover { opacity: .85; }
        .actions button:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
        @page { size: A4; margin: 14mm; }
        @media print {
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            body { background: #fff; padding: 0; font-size: 12px; }
            .sheet { max-width: none; padding: 0; border-radius: 0; }
            .parties { margin: 18px 0; }
            th, td { padding: 6px 8px; }
            .bottom { margin-top: 12px; }
            .notes { margin-top: 20px; }
            .credit { margin-top: 10px; }
            .actions { display: none; }
            table { min-width: 0; }
            tr { break-inside: avoid; }
            .bottom, .notes { break-inside: avoid; }
        }
        @media (max-width: 640px) {
            body { padding: 16px 8px; }
            .sheet { padding: 20px 16px; }
            .top, .parties, .bottom { grid-template-columns: minmax(0, 1fr); }
            .order-info { text-align: left; }
        }
    </style>
</head>
<body>
@php
    $bin = setting('invoice_bin');
    $paymentNumbers = collect([
        setting('bkash_enabled') === '1' ? setting('bkash_number') : null,
        setting('nagad_enabled') === '1' ? setting('nagad_number') : null,
    ])->filter()->unique()->implode(' / ');
    $mrpTotal = $order->items->sum(fn ($item) => $item->list_price * $item->qty);
    $discountApplied = $mrpTotal - $order->subtotal + $order->bulk_discount + $order->discount;
    $amountDue = $order->total;
@endphp
<div class="actions"><button type="button" id="print-btn">Print invoice</button></div>
<main class="sheet">
    <header class="top">
        <div>
            @if (logo_url())<img class="logo" src="{{ logo_url() }}" alt="{{ setting('site_name', 'Shahe Bazar') }}">@endif
            <h1 class="doc-title">Invoice</h1>
            <div class="meta">
                @if ($bin)
                    <div><strong>Mushak-6.3</strong></div>
                    <div><strong>BIN:</strong> {{ $bin }}</div>
                @endif
                @if ($hotline = setting('hotline') ?: setting('phone'))<div><strong>Helpline:</strong> {{ $hotline }}</div>@endif
                @if ($paymentNumbers)<div><strong>bKash/Nagad Payment:</strong> {{ $paymentNumbers }}</div>@endif
                <div><strong>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost() }}</strong></div>
            </div>
        </div>
        <div class="order-info">
            <p class="order-no">Order #{{ $order->order_number }}</p>
            <div>Status: {{ \App\Models\Order::STATUSES[$order->status] ?? ucfirst($order->status) }}</div>
            <div>Invoice Date: {{ dhaka_time($order->created_at) }}</div>
        </div>
    </header>

    <section class="parties">
        <div>
            <div class="label">Customer</div>
            <div>{{ $order->customer_name }}</div>
            <div>{{ $order->phone }}</div>
            @if ($order->email)<div>{{ $order->email }}</div>@endif
        </div>
        <div>
            <div class="label">Delivery Address</div>
            <div>{{ $order->address }}</div>
            <div>{{ collect([$order->city, $order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka'])->filter()->implode(' - ') }}</div>
        </div>
    </section>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Product</th>
                    <th scope="col" class="qty">Qty</th>
                    <th scope="col">Unit</th>
                    <th scope="col" class="num">Price</th>
                    <th scope="col" class="num">Discount</th>
                    <th scope="col" class="num">Total</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        <span class="name">{{ $item->name }}</span>
                        @if ($item->color)<span class="options">{{ $item->color }}</span>@endif
                    </td>
                    <td class="qty">{{ $item->qty }}</td>
                    <td class="unit">{{ $item->variant ?: ($item->product?->unit ?: 'pc') }}</td>
                    <td class="num">{{ money($item->list_price) }}</td>
                    <td class="num">{{ $item->discount_percent }}%</td>
                    <td class="num">{{ money($item->total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <section class="bottom">
        <div class="payment-state">Payment: {{ $order->payment_label }}, {{ ucfirst($order->payment_status) }}</div>
        <dl class="totals">
            <div><dt>MRP Total</dt><dd>{{ money($mrpTotal) }}</dd></div>
            <div><dt>Discount Applied</dt><dd>- {{ money($discountApplied) }}</dd></div>
            <div class="strong"><dt>Subtotal</dt><dd>{{ money($mrpTotal - $discountApplied) }}</dd></div>
            <div><dt>Delivery Fee</dt><dd>{{ money($order->shipping) }}</dd></div>
            <div class="grand"><dt>{{ $order->payment_status === 'paid' ? 'Total Paid' : 'Total Receivable' }}</dt><dd>{{ money($amountDue) }}</dd></div>
        </dl>
    </section>

    <footer>
        <div class="notes">
            @if ($note = setting('invoice_note', 'ডেলিভারি এক্সিকিউটিভ থাকা অবস্থায় ক্যাশ বা ডিজিটাল পেমেন্ট করে পণ্য বুঝে নিন।'))<p>{{ $note }}</p>@endif
            @if ($vatNote = setting('invoice_vat_note'))<p>{{ $vatNote }}</p>@endif
        </div>
        <div class="credit">Developed by Fara IT Fusion Ltd.</div>
    </footer>
</main>
<script nonce="{{ $cspNonce ?? '' }}">document.getElementById('print-btn').addEventListener('click', () => window.print());</script>
</body>
</html>
