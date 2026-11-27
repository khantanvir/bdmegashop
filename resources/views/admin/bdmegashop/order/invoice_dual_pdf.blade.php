<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order {{ $order->order_number }}</title>
    <style>
        @page { margin: 8mm 10mm; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #17261e; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .copy { position: relative; }
        .copy.fixed { height: 132mm; overflow: hidden; }
        .copy-tag { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 8px; font-weight: bold; letter-spacing: 1px; color: #fff; }
        .tag-customer { background: #0a8f5a; }
        .tag-office { background: #1e3a8a; }
        .stripe { height: 3px; margin-bottom: 6px; }
        .stripe.customer { background: #0a8f5a; }
        .stripe.office { background: #1e3a8a; }
        .head td { vertical-align: top; }
        .brand { font-size: 15px; font-weight: bold; color: #065f46; margin: 0; }
        .doc-title { font-size: 14px; font-weight: bold; color: #0f172a; margin: 0 0 2px; }
        .muted { color: #6b7280; }
        .r { text-align: right; }
        .c { text-align: center; }
        .box { border: 1px solid #e5e7eb; padding: 5px 6px; vertical-align: top; }
        .box h4 { margin: 0 0 3px; font-size: 8px; text-transform: uppercase; color: #065f46; letter-spacing: 0.5px; }
        .office .box h4 { color: #1e3a8a; }
        .items th { background: #065f46; color: #fff; padding: 3px 5px; font-size: 8px; text-align: left; }
        .office .items th { background: #1e3a8a; }
        .items td { padding: 3px 5px; border-bottom: 1px solid #eef2f6; }
        .items th.r { text-align: right; }
        .items th.c { text-align: center; }
        .totals td { padding: 2px 5px; }
        .grand td { font-size: 10px; font-weight: bold; border-top: 1.5px solid #065f46; }
        .office .grand td { border-top-color: #1e3a8a; }
        .internal td { padding: 2px 5px; border-bottom: 1px dotted #e5e7eb; }
        .internal .hl td { font-weight: bold; }
        .sign td { padding-top: 22px; font-size: 8px; color: #6b7280; }
        .sign span { display: inline-block; border-top: 1px solid #94a3b8; padding-top: 2px; width: 120px; text-align: center; }
        .cut { border-top: 1.5px dashed #94a3b8; margin: 7px 0 7px; position: relative; text-align: center; height: 0; }
        .cut span { position: relative; top: -6px; background: #fff; padding: 0 6px; font-size: 7.5px; color: #94a3b8; letter-spacing: 1px; }
        .pill { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7.5px; font-weight: bold; }
        .pill-yes { background: #dcfce7; color: #166534; }
        .pill-no { background: #fee2e2; color: #991b1b; }
        .pill-info { background: #e0e7ff; color: #3730a3; }
    </style>
</head>
<body>
@php
    $addr = $order->orderAddress;
    $companyName = ($company && $company->company_name) ? $company->company_name : 'BD Mega Shop';
    $companyLine = $company ? collect([$company->address, $company->city, $company->country])->filter()->implode(', ') : '';
    $companyContact = $company ? collect([$company->phone, $company->email, $company->website])->filter()->implode(' | ') : '';
    $logo = ($company && $company->company_logo && file_exists(public_path($company->company_logo)))
        ? public_path($company->company_logo)
        : (file_exists(public_path('bdmegashop/dist/images/logo/logo.png')) ? public_path('bdmegashop/dist/images/logo/logo.png') : null);

    $statusLabel = $order_statuses[$order->order_status] ?? ucfirst((string) $order->order_status);
    $payLabel = $payment_statuses[$order->payment_status] ?? ucfirst((string) $order->payment_status);
    $courier = $shipping_methods[$order->shipping_method] ?? $order->shipping_method;
    $assigned = $order->processor ? $order->processor->name : ($order->order_processing_by ? 'User #' . $order->order_processing_by : 'Unassigned');

    // Two copies fit on one A4 page when the item list is short; longer orders flow naturally.
    $fixed = $order->orderProducts->count() <= 6;
@endphp

@foreach(['customer' => 'CUSTOMER COPY', 'office' => 'OFFICE COPY'] as $copy => $copyLabel)
    @if($copy === 'office')
        <div class="cut"><span>&#9986; CUT HERE</span></div>
    @endif

    <div class="copy {{ $copy }} {{ $fixed ? 'fixed' : '' }}">
        <div class="stripe {{ $copy }}"></div>

        <table class="head">
            <tr>
                <td style="width: 55%;">
                    @if($logo)
                        <img src="{{ $logo }}" style="height: 30px;" alt="{{ $companyName }}">
                    @else
                        <p class="brand">{{ $companyName }}</p>
                    @endif
                    @if($companyLine)<div class="muted">{{ $companyLine }}</div>@endif
                    @if($companyContact)<div class="muted">{{ $companyContact }}</div>@endif
                </td>
                <td class="r">
                    <span class="copy-tag tag-{{ $copy }}">{{ $copyLabel }}</span>
                    <p class="doc-title" style="margin-top: 3px;">INVOICE</p>
                    <div><strong>Order #:</strong> {{ $order->order_number ?? $order->id }}</div>
                    <div><strong>Date:</strong> {{ optional($order->created_at)->format('d M Y, h:i A') }}</div>
                    <div><strong>Status:</strong> {{ $statusLabel }}</div>
                </td>
            </tr>
        </table>

        <table style="margin-top: 5px;">
            <tr>
                <td class="box" style="width: 50%;">
                    <h4>Customer</h4>
                    <div><strong>{{ $order->name }}</strong> &middot; {{ $order->phone }}</div>
                    @if($order->email && !str_starts_with((string) $order->email, 'guest_'))<div>{{ $order->email }}</div>@endif
                    @if($addr)
                        <div>{{ $addr->shipping_address ?: $addr->address }}</div>
                        <div>{{ collect([$addr->shipping_city ?: $addr->city, $addr->shipping_state ?: $addr->state, $addr->shipping_zipcode ?: $addr->zipcode])->filter()->implode(', ') }}</div>
                    @endif
                </td>
                <td class="box" style="width: 50%;">
                    <h4>Payment &amp; Delivery</h4>
                    <div><strong>Payment:</strong> {{ strtoupper(str_replace('_', ' ', (string) $order->payment_method)) }} ({{ $payLabel }})</div>
                    @if($order->transaction_id)<div><strong>Trx ID:</strong> {{ $order->transaction_id }}</div>@endif
                    @if($courier)<div><strong>Courier:</strong> {{ $courier }}@if($order->tracking_number) &middot; <strong>Tracking:</strong> {{ $order->tracking_number }}@endif</div>@endif
                    <div><strong>Delivery charge:</strong>
                        {{ $fin['delivery_payable'] ? 'Payable by customer' : 'Free (covered by shop)' }}
                        @if($order->delivery_charge_pay_by) &middot; paid via {{ $delivery_pay_by[$order->delivery_charge_pay_by] ?? $order->delivery_charge_pay_by }}@endif
                    </div>
                </td>
            </tr>
        </table>

        <table class="items" style="margin-top: 5px;">
            <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th>Product</th>
                <th class="r" style="width: 14%;">Unit Price</th>
                <th class="c" style="width: 7%;">Qty</th>
                <th class="r" style="width: 15%;">Total</th>
                @if($copy === 'office')
                    <th class="r" style="width: 13%;">Benefit</th>
                @endif
            </tr>
            </thead>
            <tbody>
            @foreach($order->orderProducts as $i => $item)
                @php $attrs = json_decode($item->attributes ?? '', true) ?: []; @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        {{ $item->product_name }}
                        @php $meta = collect([!empty($item->sku) ? 'SKU: ' . $item->sku : null, !empty($attrs['size']) ? 'Size: ' . $attrs['size'] : null, !empty($attrs['color']) ? 'Color: ' . $attrs['color'] : null])->filter()->implode(' | '); @endphp
                        @if($meta)<span class="muted" style="font-size: 7.5px;"> &mdash; {{ $meta }}</span>@endif
                    </td>
                    <td class="r">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="c">{{ $item->quantity }}</td>
                    <td class="r">{{ number_format((float) $item->line_total, 2) }}</td>
                    @if($copy === 'office')
                        <td class="r">{{ number_format(\App\Models\BdMegaShop\Order\Order::itemBenefit($item), 2) }}</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>

        <table style="margin-top: 5px;">
            <tr>
                <td style="width: 55%; vertical-align: top; padding-right: 8px;">
                    @if($copy === 'office')
                        <table class="internal">
                            <tr><td colspan="2" style="font-size: 8px; font-weight: bold; color: #1e3a8a; text-transform: uppercase;">Internal (office use only)</td></tr>
                            <tr><td>Order benefit (gross)</td><td class="r">BDT {{ number_format($fin['benefit'], 2) }}</td></tr>
                            <tr>
                                <td>Assigned person: <strong>{{ $assigned }}</strong>@if($order->order_processing_by) ({{ rtrim(rtrim(number_format($fin['commission_pct'], 2), '0'), '.') }}%)@endif</td>
                                <td class="r">BDT {{ number_format($fin['commission'], 2) }}
                                    @if($order->order_processing_by)
                                        <span class="pill {{ $fin['commission_paid'] ? 'pill-yes' : 'pill-no' }}">{{ $fin['commission_paid'] ? 'PAID' : 'UNPAID' }}</span>
                                    @endif
                                </td>
                            </tr>
                            @if($fin['shop_delivery_cost'] > 0)
                                <tr><td>Delivery cost (shop)</td><td class="r">- BDT {{ number_format($fin['shop_delivery_cost'], 2) }}</td></tr>
                            @endif
                            @if($fin['discount'] > 0)
                                <tr><td>Discount given</td><td class="r">- BDT {{ number_format($fin['discount'], 2) }}</td></tr>
                            @endif
                            <tr class="hl"><td>Net benefit</td><td class="r">BDT {{ number_format($fin['net_benefit'], 2) }}</td></tr>
                        </table>
                        @if($order->admin_note)
                            <div class="muted" style="margin-top: 3px;"><strong>Admin note:</strong> {{ \Illuminate\Support\Str::limit($order->admin_note, 160) }}</div>
                        @endif
                    @else
                        @if($order->note)
                            <div class="box"><h4>Order Note</h4>{{ \Illuminate\Support\Str::limit($order->note, 220) }}</div>
                        @endif
                        <div class="muted" style="margin-top: 4px;">Thank you for shopping with {{ $companyName }}.</div>
                    @endif
                </td>
                <td style="vertical-align: top;">
                    <table class="totals">
                        <tr><td>Subtotal</td><td class="r">BDT {{ number_format($fin['subtotal'], 2) }}</td></tr>
                        @if($fin['discount'] > 0)
                            <tr><td>Discount</td><td class="r">- BDT {{ number_format($fin['discount'], 2) }}</td></tr>
                        @endif
                        <tr>
                            <td>Delivery Charge @unless($fin['delivery_payable'])<span class="pill pill-info">FREE</span>@endunless</td>
                            <td class="r">{{ $fin['delivery_payable'] ? '+ BDT ' . number_format($fin['delivery_charge'], 2) : 'BDT 0.00' }}</td>
                        </tr>
                        <tr class="grand"><td>Grand Total</td><td class="r">BDT {{ number_format($fin['total'], 2) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="sign">
            <tr>
                <td><span>{{ $copy === 'customer' ? 'Customer Signature' : 'Received By' }}</span></td>
                <td class="r"><span>Authorized Signature</span></td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
