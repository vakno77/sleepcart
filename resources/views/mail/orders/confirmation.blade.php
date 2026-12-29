<!DOCTYPE html>
<html lang="en">
    <body style="font-family: sans-serif; color: #0f172a;">
        <h1 style="font-size: 20px;">Thank you for your order</h1>
        <p>We received your payment for order {{ $order->reference() }}.</p>

        <table cellpadding="6" style="border-collapse: collapse;">
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->quantity }} × {{ $item->name }}</td>
                    <td align="right">{{ $order->formatPrice($item->line_total) }}</td>
                </tr>
            @endforeach
            @if ($order->discount)
                <tr>
                    <td>Coupon {{ $order->coupon_code }}</td>
                    <td align="right">−{{ $order->formatPrice($order->discount) }}</td>
                </tr>
            @endif
            <tr>
                <td><strong>Total</strong></td>
                <td align="right"><strong>{{ $order->formatPrice($order->total) }}</strong></td>
            </tr>
            <tr>
                <td>Includes VAT</td>
                <td align="right">{{ $order->formatPrice($order->vat) }}</td>
            </tr>
        </table>

        <p>
            Delivery address:<br>
            {{ $order->name }}<br>
            {{ $order->address }}<br>
            {{ $order->postal_code }} {{ $order->city }}, {{ $order->market->name }}
        </p>
    </body>
</html>
