<x-layout title="Checkout">
    <div class="flex flex-col gap-6">
        <h1 class="text-3xl font-semibold tracking-tight">Checkout</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="grid gap-8 lg:grid-cols-3">
            @csrf
            {{-- The total the customer agrees to: the order is refused if prices or the coupon changed meanwhile. --}}
            <input type="hidden" name="total" value="{{ $summary['total'] }}">

            <fieldset class="flex flex-col gap-4 lg:col-span-2">
                <legend class="mb-4 text-lg font-semibold">Delivery address in {{ $market->name }}</legend>

                @foreach ([
                    'email' => ['Email', 'email', 'email', 255],
                    'name' => ['Full name', 'text', 'name', 255],
                    'address' => ['Street and house number', 'text', 'street-address', 255],
                    'postal_code' => ['Postal code', 'text', 'postal-code', 20],
                    'city' => ['City', 'text', 'address-level2', 255],
                ] as $field => [$label, $type, $autocomplete, $maxLength])
                    <div class="flex flex-col gap-1">
                        <label for="{{ $field }}" class="text-sm font-medium">{{ $label }}</label>
                        <input
                            id="{{ $field }}"
                            type="{{ $type }}"
                            name="{{ $field }}"
                            value="{{ old($field) }}"
                            autocomplete="{{ $autocomplete }}"
                            maxlength="{{ $maxLength }}"
                            required
                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 aria-invalid:border-red-500"
                        >
                        @error($field)
                            <p id="{{ $field }}-error" class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </fieldset>

            <aside class="flex h-fit flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-lg font-semibold">Your order</h2>

                <ul class="flex flex-col gap-3 text-sm">
                    @foreach ($summary['lines'] as $line)
                        <li class="flex justify-between gap-4">
                            <span>{{ $line['quantity'] }} × {{ $line['item']->variant->product->name }}, {{ $line['item']->variant->sizeLabel() }}</span>
                            <span>{{ $market->formatPrice($line['line_total']) }}</span>
                        </li>
                    @endforeach
                    @if ($summary['coupon_applies'])
                        <li class="flex justify-between gap-4 text-emerald-700">
                            <span>Coupon {{ $summary['coupon']->code }}</span>
                            <span>−{{ $market->formatPrice($summary['discount']) }}</span>
                        </li>
                    @endif
                </ul>

                <dl class="flex flex-col gap-2 border-t border-slate-200 pt-4 text-sm">
                    <div class="flex justify-between text-base font-semibold">
                        <dt>Total</dt>
                        <dd>{{ $market->formatPrice($summary['total']) }}</dd>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <dt>Includes {{ $market->vatPercentage() }}% VAT</dt>
                        <dd>{{ $market->formatPrice($summary['vat']) }}</dd>
                    </div>
                </dl>

                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-3 font-medium text-white hover:bg-indigo-700">
                    Continue to payment
                </button>
                <p class="text-sm text-slate-500">You pay by card on Stripe's secure page. We hold your items for 30 minutes.</p>
            </aside>
        </form>
    </div>
</x-layout>
