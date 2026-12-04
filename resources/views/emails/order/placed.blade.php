<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0; padding:0; background:#f3f4f6; font-family: Arial, Helvetica, sans-serif; color:#0b2545;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6; padding:24px 0;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:8px; overflow:hidden;">
                <tr>
                    <td style="background:#0b2545; color:#ffffff; padding:20px 24px;">
                        <h2 style="margin:0;">Thank you for your order!</h2>
                        <p style="margin:6px 0 0;">Order <strong>{{ $order->order_number }}</strong> has been placed successfully.</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;">
                        <p style="margin-top:0;">Hi {{ $order->name }},</p>
                        <p>We have received your order and will contact you shortly to confirm delivery. Your invoice is attached to this email as a PDF.</p>

                        <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse; font-size:14px;">
                            <tr style="background:#f0f9ff;">
                                <th align="left" style="border-bottom:1px solid #bae6fd;">Product</th>
                                <th align="right" style="border-bottom:1px solid #bae6fd;">Qty</th>
                                <th align="right" style="border-bottom:1px solid #bae6fd;">Total</th>
                            </tr>
                            @foreach($order->orderProducts as $item)
                                <tr>
                                    <td style="border-bottom:1px solid #eee;">{{ $item->product_name }}</td>
                                    <td align="right" style="border-bottom:1px solid #eee;">{{ $item->quantity }}</td>
                                    <td align="right" style="border-bottom:1px solid #eee;">BDT {{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                            <tr><td colspan="2" align="right">Subtotal</td><td align="right">BDT {{ number_format((float) $order->subtotal, 2) }}</td></tr>
                            <tr><td colspan="2" align="right">Delivery Charge</td><td align="right">BDT {{ number_format((float) $order->delivery_charge, 2) }}</td></tr>
                            <tr><td colspan="2" align="right"><strong>Grand Total</strong></td><td align="right"><strong>BDT {{ number_format((float) $order->total, 2) }}</strong></td></tr>
                        </table>

                        <p style="margin-top:20px;">
                            <strong>Payment Method:</strong> {{ strtoupper(str_replace('_', ' ', $order->payment_method)) }}<br>
                            @if($order->orderAddress)
                                <strong>Shipping To:</strong>
                                {{ $order->orderAddress->shipping_address }}, {{ $order->orderAddress->shipping_city }}
                            @endif
                        </p>

                        <p style="margin-bottom:0;">Regards,<br>BD Mega Shop</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
