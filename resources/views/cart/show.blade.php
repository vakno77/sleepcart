<x-layout title="Cart">
    <div class="flex flex-col gap-6">
        <h1 class="text-3xl font-semibold tracking-tight">Your cart</h1>

        @if (session('status'))
            <p class="rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif

        @error('cart')
            <p class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>
        @enderror

        @foreach ($pendingOrders as $pendingOrder)
            <p class="rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Order {{ $pendingOrder->reference() }} is waiting for payment.
                <a href="{{ route('orders.show', ['order' => $pendingOrder]) }}" class="font-medium underline">Pay or cancel it</a>
            </p>
        @endforeach

        @if (! $summary || (empty($summary['lines']) && empty($summary['unavailable'])))
            <div class="rounded-lg border border-dashed border-slate-300 p-10 text-center text-slate-500">
                <p>Your cart is empty.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-block font-medium text-indigo-600 hover:underline">Browse products</a>
            </div>
        @else
            <div class="grid gap-8 lg:grid-cols-3">
                <div class="flex flex-col gap-4 lg:col-span-2">
                    @foreach ($summary['lines'] as $line)
                        @php($variant = $line['item']->variant)
                        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-slate-200 bg-white p-4">
                            <div class="min-w-48 grow">
                                <a href="{{ route('products.show', $variant->product) }}" class="font-medium hover:text-indigo-600">{{ $variant->product->name }}</a>
                                <p class="text-sm text-slate-500">
                                    {{ $variant->sizeLabel() }}@if ($variant->firmness) · {{ $variant->firmness->name }}@endif
                                    · {{ $market->formatPrice($line['unit_price']) }} each
                                </p>
                                @if ($line['limited'])
                                    <p class="text-sm text-amber-700">Only {{ $line['quantity'] }} left, so we reduced the quantity.</p>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('cart.items.update', $line['item']) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="quantity-{{ $line['item']->id }}" class="sr-only">Quantity</label>
                                <select id="quantity-{{ $line['item']->id }}" name="quantity" class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                    @foreach (range(1, max(1, min($variant->stock, \App\Models\Cart::MAX_QUANTITY))) as $quantity)
                                        <option value="{{ $quantity }}" @selected($quantity === $line['quantity'])>{{ $quantity }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="text-sm text-indigo-600 hover:underline">Update</button>
                            </form>

                            <p class="w-28 text-right font-semibold">{{ $market->formatPrice($line['line_total']) }}</p>

                            <form method="POST" action="{{ route('cart.items.destroy', $line['item']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-slate-500 hover:text-red-600">Remove</button>
                            </form>
                        </div>
                    @endforeach

                    @foreach ($summary['unavailable'] as $item)
                        <div class="flex items-center justify-between gap-4 rounded-lg border border-dashed border-slate-300 p-4 text-slate-500">
                            <p>{{ $item->variant->product->name }} ({{ $item->variant->sizeLabel() }}) is no longer available in {{ $market->name }}.</p>
                            <form method="POST" action="{{ route('cart.items.destroy', $item) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm hover:text-red-600">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <aside class="flex h-fit flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
                    <dl class="flex flex-col gap-2 text-sm">
                        <div class="flex justify-between">
                            <dt>Subtotal ({{ $summary['quantity'] }} {{ Str::plural('item', $summary['quantity']) }})</dt>
                            <dd>{{ $market->formatPrice($summary['subtotal']) }}</dd>
                        </div>
                        @if ($summary['coupon_applies'])
                            <div class="flex justify-between text-emerald-700">
                                <dt>Coupon {{ $summary['coupon']->code }}</dt>
                                <dd>−{{ $market->formatPrice($summary['discount']) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-semibold">
                            <dt>Total</dt>
                            <dd>{{ $market->formatPrice($summary['total']) }}</dd>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <dt>Includes {{ $market->vatPercentage() }}% VAT</dt>
                            <dd>{{ $market->formatPrice($summary['vat']) }}</dd>
                        </div>
                    </dl>

                    @if ($summary['coupon'] && ! $summary['coupon_applies'])
                        <p class="text-sm text-amber-700">Coupon {{ $summary['coupon']->code }} can't be used in {{ $market->name }}.</p>
                    @endif

                    @if ($summary['coupon'])
                        <form method="POST" action="{{ route('cart.coupon.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-slate-500 hover:text-red-600">Remove coupon {{ $summary['coupon']->code }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('cart.coupon.store') }}" class="flex flex-col gap-2">
                            @csrf
                            <label for="code" class="text-sm font-medium">Coupon code</label>
                            <div class="flex gap-2">
                                <input id="code" name="code" value="{{ old('code') }}" maxlength="32" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm uppercase">
                                <button type="submit" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Apply</button>
                            </div>
                            @error('code')
                                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif

                    @if ($summary['lines'] && $summary['total'] < \App\Models\Order::MINIMUM_TOTAL)
                        <p class="text-sm text-amber-700">Orders must be at least {{ $market->formatPrice(\App\Models\Order::MINIMUM_TOTAL) }}. Add another item to check out.</p>
                    @elseif ($summary['lines'])
                        <a href="{{ route('checkout.show') }}" class="rounded-md bg-indigo-600 px-4 py-3 text-center font-medium text-white hover:bg-indigo-700">
                            Go to checkout
                        </a>
                    @endif
                </aside>
            </div>
        @endif
    </div>
</x-layout>
