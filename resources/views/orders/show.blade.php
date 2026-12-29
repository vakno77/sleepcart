@use(App\OrderStatus)

<x-layout :title="'Order '.$order->reference()">
    <div class="flex max-w-2xl flex-col gap-6">
        <h1 class="text-4xl font-bold tracking-tight">
            @if ($order->status === OrderStatus::Paid)
                Thank you for your order
            @elseif ($order->status === OrderStatus::Cancelled)
                Order cancelled
            @else
                {{ $returned ? 'Confirming your payment' : 'Your order is waiting for payment' }}
            @endif
        </h1>

        @error('order')
            <p class="notice border-alert" role="alert">{{ $message }}</p>
        @enderror

        @if ($order->status === OrderStatus::Paid)
            <p>We received your payment and will email a confirmation to {{ $order->email }}.</p>
        @elseif ($order->status === OrderStatus::Cancelled)
            <p>
                You have not been charged for this order.
                <a href="{{ route('cart.show') }}" class="link">Go to your cart</a>
            </p>
        @elseif ($returned)
            <p>
                This usually takes a few seconds.
                <a href="{{ request()->fullUrl() }}" class="link">Check again</a>
            </p>
        @else
            <p>We are holding your items for a limited time. Pay now or cancel to change your cart.</p>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ $order->stripe_session_url }}" class="button">Continue to payment</a>
                <form method="POST" action="{{ route('orders.destroy', ['order' => $order]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="link">Cancel order</button>
                </form>
            </div>
        @endif

        <section class="flex flex-col gap-5 bg-sheet p-6">
            <h2 class="text-xl font-bold">Order {{ $order->reference() }}</h2>

            <ul class="flex flex-col gap-3">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4">
                        <span>{{ $item->quantity }} × {{ $item->name }}</span>
                        <span>{{ $order->formatPrice($item->line_total) }}</span>
                    </li>
                @endforeach
                @if ($order->discount)
                    <li class="flex justify-between gap-4">
                        <span>Coupon {{ $order->coupon_code }}</span>
                        <span>−{{ $order->formatPrice($order->discount) }}</span>
                    </li>
                @endif
            </ul>

            <dl class="flex flex-col gap-2 border-t-2 border-ink pt-4">
                <div class="flex justify-between text-xl font-bold">
                    <dt>Total</dt>
                    <dd>{{ $order->formatPrice($order->total) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt>Includes VAT</dt>
                    <dd>{{ $order->formatPrice($order->vat) }}</dd>
                </div>
            </dl>

            <address class="border-t border-ink/25 pt-4 not-italic">
                {{ $order->name }}<br>
                {{ $order->address }}<br>
                {{ $order->postal_code }} {{ $order->city }}, {{ $order->market->name }}
            </address>
        </section>
    </div>
</x-layout>
