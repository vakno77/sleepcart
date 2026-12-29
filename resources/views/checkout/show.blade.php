<x-layout title="Checkout">
    <div class="flex flex-col gap-6">
        <h1 class="text-4xl font-bold tracking-tight">Checkout</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="grid items-start gap-10 lg:grid-cols-3">
            @csrf
            {{-- The total the customer agrees to: the order is refused if prices or the coupon changed meanwhile. --}}
            <input type="hidden" name="total" value="{{ $summary['total'] }}">

            <fieldset class="flex max-w-xl flex-col gap-5 lg:col-span-2">
                <legend class="mb-5 text-xl font-bold">Delivery address in {{ $market->name }}</legend>

                @foreach ([
                    'email' => ['Email', 'email', 'email', 255],
                    'name' => ['Full name', 'text', 'name', 255],
                    'address' => ['Street and house number', 'text', 'street-address', 255],
                    'postal_code' => ['Postal code', 'text', 'postal-code', 20],
                    'city' => ['City', 'text', 'address-level2', 255],
                ] as $field => [$label, $type, $autocomplete, $maxLength])
                    <div class="flex flex-col gap-1">
                        <label for="{{ $field }}" class="font-semibold">{{ $label }}</label>
                        <input
                            id="{{ $field }}"
                            type="{{ $type }}"
                            name="{{ $field }}"
                            value="{{ old($field) }}"
                            autocomplete="{{ $autocomplete }}"
                            maxlength="{{ $maxLength }}"
                            required
                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                            class="field"
                        >
                        @error($field)
                            <p id="{{ $field }}-error" class="font-semibold text-alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </fieldset>

            <aside class="flex flex-col gap-5 bg-sheet p-6">
                <h2 class="text-xl font-bold">Your order</h2>

                <ul class="flex flex-col gap-3">
                    @foreach ($summary['lines'] as $line)
                        <li class="flex justify-between gap-4">
                            <span>{{ $line['quantity'] }} × {{ $line['item']->variant->product->name }}, {{ $line['item']->variant->sizeLabel() }}@if ($line['item']->variant->firmness), {{ Str::lower($line['item']->variant->firmness->name) }}@endif</span>
                            <span>{{ $market->formatPrice($line['line_total']) }}</span>
                        </li>
                    @endforeach
                    @if ($summary['coupon_applies'])
                        <li class="flex justify-between gap-4">
                            <span>Coupon {{ $summary['coupon']->code }}</span>
                            <span>−{{ $market->formatPrice($summary['discount']) }}</span>
                        </li>
                    @endif
                </ul>

                <dl class="flex flex-col gap-2 border-t-2 border-ink pt-4">
                    <div class="flex justify-between text-xl font-bold">
                        <dt>Total</dt>
                        <dd>{{ $market->formatPrice($summary['total']) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Includes {{ $market->vatPercentage() }}% VAT</dt>
                        <dd>{{ $market->formatPrice($summary['vat']) }}</dd>
                    </div>
                </dl>

                <button type="submit" class="button text-lg">
                    Continue to payment
                </button>
                <p>You pay by card on Stripe's secure page. We hold your items for 30 minutes.</p>
            </aside>
        </form>
    </div>
</x-layout>
