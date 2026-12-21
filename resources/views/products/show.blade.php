<x-layout :title="$product->name">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm text-slate-500">
        <a href="{{ route('products.index') }}" class="hover:text-indigo-600">All products</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-indigo-600">{{ $product->category->name }}</a>
    </nav>

    <div class="grid gap-8 md:grid-cols-2">
        <x-product-image class="aspect-square rounded-lg" />

        <div class="flex flex-col gap-6">
            <div class="flex flex-col gap-3">
                <h1 class="text-3xl font-semibold tracking-tight">{{ $product->name }}</h1>
                <p class="text-slate-600">{{ $product->description }}</p>
            </div>

            @error('variant_id')
                <p class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

            @if ($product->variants->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 p-6 text-slate-500">
                    This product is not available in {{ $market->name }}.
                </p>
            @else
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-slate-500">
                        <tr>
                            <th scope="col" class="py-2 font-medium">Size</th>
                            <th scope="col" class="py-2 font-medium">Firmness</th>
                            <th scope="col" class="py-2 font-medium">Availability</th>
                            <th scope="col" class="py-2 text-right font-medium">Price</th>
                            <th scope="col" class="py-2"><span class="sr-only">Add to cart</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($product->variants as $variant)
                            <tr>
                                <td class="py-3">{{ $variant->sizeLabel() }}</td>
                                <td class="py-3">{{ $variant->firmness?->name ?? '—' }}</td>
                                <td class="py-3">
                                    @if (! $variant->isInStock())
                                        <span class="text-red-600">Sold out</span>
                                    @elseif ($variant->isLowOnStock())
                                        <span class="text-amber-600">Only {{ $variant->stock }} left</span>
                                    @else
                                        <span class="text-emerald-600">In stock</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right font-semibold">{{ $market->formatPrice($variant->priceIn($market->currency)) }}</td>
                                <td class="py-3 pl-4 text-right">
                                    @if ($variant->isInStock())
                                        <form method="POST" action="{{ route('cart.items.store') }}">
                                            @csrf
                                            <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                            <button type="submit" class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700">
                                                Add<span class="sr-only"> {{ $variant->sizeLabel() }} to cart</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-layout>
