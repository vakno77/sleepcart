<x-layout title="Cart">
    <div class="flex flex-col gap-6">
        <h1 class="text-4xl font-bold tracking-tight">Your cart</h1>

        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif

        @error('cart')
            <p class="notice border-alert" role="alert">{{ $message }}</p>
        @enderror

        @foreach ($pendingOrders as $pendingOrder)
            <p class="notice border-blanket">
                Order {{ $pendingOrder->reference() }} is waiting for payment.
                <a href="{{ route('orders.show', ['order' => $pendingOrder]) }}" class="link">Pay or cancel it</a>
            </p>
        @endforeach

        @if (! $summary || (empty($summary['lines']) && empty($summary['unavailable'])))
            <div class="flex flex-col items-start gap-5 text-lg">
                <p>Your cart is empty.</p>
                <a href="{{ route('products.index') }}" class="button">Browse products</a>
            </div>
        @else
            <div class="grid items-start gap-10 lg:grid-cols-3">
                <div class="border-t-2 border-ink lg:col-span-2">
                    @foreach ($summary['lines'] as $line)
                        @php($variant = $line['item']->variant)
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 border-b border-ink/25 py-5">
                            <div class="min-w-48 grow">
                                <a href="{{ route('products.show', $variant->product) }}" class="text-lg font-semibold hover:underline">{{ $variant->product->name }}</a>
                                <p>
                                    {{ $variant->sizeLabel() }}@if ($variant->firmness), {{ Str::lower($variant->firmness->name) }}@endif,
                                    {{ $market->formatPrice($line['unit_price']) }} each
                                </p>
                                @if ($line['limited'])
                                    <p class="font-semibold">Only {{ $line['quantity'] }} left, so we reduced the quantity.</p>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('cart.items.update', $line['item']) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="quantity-{{ $line['item']->id }}" class="sr-only">Quantity</label>
                                <select id="quantity-{{ $line['item']->id }}" name="quantity" class="field w-auto py-2">
                                    @foreach (range(1, max(1, min($variant->stock, \App\Models\Cart::MAX_QUANTITY))) as $quantity)
                                        <option value="{{ $quantity }}" @selected($quantity === $line['quantity'])>{{ $quantity }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="link py-2">Update</button>
                            </form>

                            <p class="grow text-right text-lg font-semibold sm:w-28 sm:grow-0">{{ $market->formatPrice($line['line_total']) }}</p>

                            <form method="POST" action="{{ route('cart.items.destroy', $line['item']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link py-2">Remove</button>
                            </form>
                        </div>
                    @endforeach

                    @foreach ($summary['unavailable'] as $item)
                        <div class="flex items-center justify-between gap-4 border-b border-ink/25 py-5">
                            <p>{{ $item->variant->product->name }} ({{ $item->variant->sizeLabel() }}) is no longer available in {{ $market->name }}.</p>
                            <form method="POST" action="{{ route('cart.items.destroy', $item) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link py-2">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <aside class="flex flex-col gap-5 bg-sheet p-6">
                    <dl class="flex flex-col gap-2">
                        <div class="flex justify-between">
                            <dt>Subtotal ({{ $summary['quantity'] }} {{ Str::plural('item', $summary['quantity']) }})</dt>
                            <dd>{{ $market->formatPrice($summary['subtotal']) }}</dd>
                        </div>
                        @if ($summary['coupon_applies'])
                            <div class="flex justify-between">
                                <dt>Coupon {{ $summary['coupon']->code }}</dt>
                                <dd>−{{ $market->formatPrice($summary['discount']) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t-2 border-ink pt-3 text-xl font-bold">
                            <dt>Total</dt>
                            <dd>{{ $market->formatPrice($summary['total']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Includes {{ $market->vatPercentage() }}% VAT</dt>
                            <dd>{{ $market->formatPrice($summary['vat']) }}</dd>
                        </div>
                    </dl>

                    @if ($summary['coupon'] && ! $summary['coupon_applies'])
                        <p class="font-semibold">Coupon {{ $summary['coupon']->code }} can't be used in {{ $market->name }}.</p>
                    @endif

                    @if ($summary['coupon'])
                        <form method="POST" action="{{ route('cart.coupon.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link">Remove coupon {{ $summary['coupon']->code }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('cart.coupon.store') }}" class="flex flex-col gap-2">
                            @csrf
                            <label for="code" class="font-semibold">Coupon code</label>
                            <div class="flex gap-2">
                                <input id="code" name="code" value="{{ old('code') }}" maxlength="32" class="field uppercase">
                                <button type="submit" class="cursor-pointer rounded-md border-2 border-ink px-4 font-semibold hover:bg-ink hover:text-white">Apply</button>
                            </div>
                            @error('code')
                                <p class="font-semibold text-alert" role="alert">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif

                    @if ($summary['lines'] && $summary['total'] < \App\Models\Order::MINIMUM_TOTAL)
                        <p class="font-semibold">Orders must be at least {{ $market->formatPrice(\App\Models\Order::MINIMUM_TOTAL) }}. Add another item to check out.</p>
                    @elseif ($summary['lines'])
                        <a href="{{ route('checkout.show') }}" class="button text-lg">
                            Go to checkout
                        </a>
                    @endif
                </aside>
            </div>
        @endif
    </div>
</x-layout>
