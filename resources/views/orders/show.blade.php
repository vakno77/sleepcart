@use(App\OrderStatus)

<x-layout :title="'Order '.$order->reference()">
    <div class="mx-auto flex max-w-2xl flex-col gap-6">
        <h1 class="text-3xl font-semibold tracking-tight">
            @if ($order->status === OrderStatus::Paid)
                Thank you for your order
            @elseif ($order->status === OrderStatus::Cancelled)
                Order cancelled
            @else
                {{ $returned ? 'Confirming your payment' : 'Your order is waiting for payment' }}
            @endif
        </h1>

        @error('order')
            <p class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>
        @enderror

        @if ($order->status === OrderStatus::Paid)
            <p>We received your payment and will email a confirmation to {{ $order->email }}.</p>
        @elseif ($order->status === OrderStatus::Cancelled)
            <p>
                You have not been charged for this order.
                <a href="{{ route('cart.show') }}" class="font-medium text-indigo-600 hover:underline">Go to your cart</a>
            </p>
        @elseif ($returned)
            <p>
                This usually takes a few seconds.
                <a href="{{ request()->fullUrl() }}" class="font-medium text-indigo-600 hover:underline">Check again</a>
            </p>
        @else
            <p>We are holding your items for a limited time. Pay now or cancel to change your cart.</p>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ $order->stripe_session_url }}" class="rounded-md bg-indigo-600 px-4 py-3 font-medium text-white hover:bg-indigo-700">Continue to payment</a>
                <form method="POST" action="{{ route('orders.destroy', ['order' => $order]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm text-slate-500 hover:text-red-600">Cancel order</button>
                </form>
            </div>
        @endif

        <section class="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6 text-sm">
            <h2 class="text-lg font-semibold">Order {{ $order->reference() }}</h2>

            <ul class="flex flex-col gap-3">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4">
                        <span>{{ $item->quantity }} × {{ $item->name }}</span>
                        <span>{{ $order->formatPrice($item->line_total) }}</span>
                    </li>
                @endforeach
                @if ($order->discount)
                    <li class="flex justify-between gap-4 text-emerald-700">
                        <span>Coupon {{ $order->coupon_code }}</span>
                        <span>−{{ $order->formatPrice($order->discount) }}</span>
                    </li>
                @endif
            </ul>

            <dl class="flex flex-col gap-2 border-t border-slate-200 pt-4">
                <div class="flex justify-between text-base font-semibold">
                    <dt>Total</dt>
                    <dd>{{ $order->formatPrice($order->total) }}</dd>
                </div>
                <div class="flex justify-between text-slate-500">
                    <dt>Includes VAT</dt>
                    <dd>{{ $order->formatPrice($order->vat) }}</dd>
                </div>
            </dl>

            <address class="border-t border-slate-200 pt-4 not-italic">
                {{ $order->name }}<br>
                {{ $order->address }}<br>
                {{ $order->postal_code }} {{ $order->city }}, {{ $order->market->name }}
            </address>
        </section>
    </div>
</x-layout>
