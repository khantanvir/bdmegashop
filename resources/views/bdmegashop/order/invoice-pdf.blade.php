<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #17261e; margin: 0; }
        .stripe { height: 6px; background: #0a8f5a; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .title { font-size: 24px; font-weight: bold; color: #065f46; margin: 0; }
        .muted { color: #6b7280; }
        .box { border: 1px solid #e5e7eb; padding: 10px; vertical-align: top; }
        .box h4 { margin: 0 0 6px; font-size: 12px; text-transform: uppercase; color: #065f46; }
        .items th { background: #065f46; color: #fff; padding: 7px; font-size: 11px; text-align: left; }
        .items td { padding: 7px; border-bottom: 1px solid #e5e7eb; }
        .r, .items th.r { text-align: right; }
        .totals td { padding: 5px 7px; }
        .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #065f46; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #6b7280; }
    </style>
</head>
<body>
@php
    $addr = $order->orderAddress;
    $logo = public_path('bdmegashop/dist/images/logo/logo.png');
@endphp
<div class="stripe"></div>

<table class="head">
    <tr>
        <td>
            @if(file_exists($logo))
                <img src="{{ $logo }}" style="height: 48px;" alt="BD Mega Shop">
            @else
                <p class="title">BD Mega Shop</p>
            @endif
        </td>
        <td class="r">
            <p class="title">INVOICE</p>
            <div><strong>Order #:</strong> {{ $order->order_number }}</div>
            <div><strong>Date:</strong> {{ optional($order->created_at)->format('d M Y, h:i A') }}</div>
            <div><strong>Status:</strong> {{ ucfirst($order->order_status) }}</div>
        </td>
    </tr>
</table>

<table style="margin-top: 18px;">
    <tr>
        <td class="box" style="width: 50%;">
            <h4>Billing Details</h4>
            <div><strong>{{ $order->name }}</strong></div>
            <div>{{ $order->email }}</div>
            <div>{{ $order->phone }}</div>
            @if($addr)
                <div>{{ $addr->address }}</div>
                <div>{{ collect([$addr->city, $addr->state, $addr->zipcode])->filter()->implode(', ') }}</div>
            @endif
        </td>
        <td class="box" style="width: 50%;">
            <h4>Shipping Address</h4>
            @if($addr)
                <div><strong>{{ $addr->name }}</strong></div>
                <div>{{ $addr->shipping_address }}</div>
                <div>{{ collect([$addr->shipping_city, $addr->shipping_state, $addr->shipping_zipcode])->filter()->implode(', ') }}</div>
            @endif
            <div style="margin-top: 6px;">
                <strong>Payment:</strong> {{ strtoupper(str_replace('_', ' ', $order->payment_method)) }}
                ({{ ucfirst($order->payment_status) }})
            </div>
            @if($order->payment_method === 'bkash')
                <div><strong>bKash No:</strong> {{ $order->bkash_number }}</div>
                <div><strong>Reference:</strong> {{ $order->bkash_reference_number }}</div>
            @endif
        </td>
    </tr>
</table>

<table class="items" style="margin-top: 18px;">
    <thead>
    <tr>
        <th style="width: 5%;">#</th>
        <th>Product</th>
        <th class="r" style="width: 15%;">Unit Price</th>
        <th class="r" style="width: 8%;">Qty</th>
        <th class="r" style="width: 17%;">Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach($order->orderProducts as $i => $item)
        @php $attrs = json_decode($item->attributes ?? '', true) ?: []; @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>
                {{ $item->product_name }}
                @if(!empty($item->sku))<div class="muted" style="font-size: 10px;">SKU: {{ $item->sku }}</div>@endif
                @if(!empty($attrs['size']) || !empty($attrs['color']))
                    <div class="muted" style="font-size: 10px;">
                        @if(!empty($attrs['size']))Size: {{ $attrs['size'] }}@endif
                        @if(!empty($attrs['size']) && !empty($attrs['color'])) | @endif
                        @if(!empty($attrs['color']))Color: {{ $attrs['color'] }}@endif
                    </div>
                @endif
            </td>
            <td class="r">{{ number_format((float) $item->unit_price, 2) }}</td>
            <td class="r">{{ $item->quantity }}</td>
            <td class="r">{{ number_format((float) $item->line_total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals" style="margin-top: 10px; width: 45%; margin-left: 55%;">
    <tr><td>Subtotal</td><td class="r">BDT {{ number_format((float) $order->subtotal, 2) }}</td></tr>
    <tr><td>Delivery Charge</td><td class="r">BDT {{ number_format((float) $order->delivery_charge, 2) }}</td></tr>
    @if((float) $order->discount_amount > 0)
        <tr><td>Discount</td><td class="r">- BDT {{ number_format((float) $order->discount_amount, 2) }}</td></tr>
    @endif
    <tr class="grand"><td>Grand Total</td><td class="r">BDT {{ number_format((float) $order->total, 2) }}</td></tr>
</table>

@if(!empty($order->note))
    <div class="box" style="margin-top: 18px;">
        <h4>Order Note</h4>
        {{ $order->note }}
    </div>
@endif

<div class="footer">
    Thank you for shopping with BD Mega Shop. This is a computer-generated invoice and does not require a signature.
</div>
</body>
</html>
