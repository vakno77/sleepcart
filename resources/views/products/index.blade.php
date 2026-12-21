<x-layout :title="$category?->name ?? 'All products'">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <h1 class="text-3xl font-semibold tracking-tight">{{ $category?->name ?? 'All products' }}</h1>

            <form method="GET" action="{{ route('products.index') }}" role="search" class="flex gap-2">
                @if ($category)
                    <input type="hidden" name="category" value="{{ $category->slug }}">
                @endif
                <label for="q" class="sr-only">Search products</label>
                <input
                    id="q"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search products"
                    maxlength="100"
                    class="w-64 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                >
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Search
                </button>
            </form>
        </div>

        <nav aria-label="Categories" class="flex flex-wrap gap-2">
            @foreach ([null, ...$categories] as $item)
                @php($isSelected = $item?->is($category) ?? $category === null)
                <a
                    href="{{ route('products.index', array_filter(['category' => $item?->slug, 'q' => $search])) }}"
                    @class([
                        'rounded-full border px-4 py-1.5 text-sm',
                        'border-indigo-600 bg-indigo-600 text-white' => $isSelected,
                        'border-slate-300 bg-white hover:border-slate-400' => ! $isSelected,
                    ])
                    @if ($isSelected) aria-current="page" @endif
                >
                    {{ $item?->name ?? 'All' }}
                </a>
            @endforeach
        </nav>

        @if ($products->isEmpty())
            <p class="rounded-lg border border-dashed border-slate-300 p-12 text-center text-slate-500">
                No products found{{ $search !== '' ? ' for “'.$search.'”' : '' }}.
            </p>
        @else
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <li>
                        <a href="{{ route('products.show', ['product' => $product]) }}" class="group flex h-full flex-col overflow-hidden rounded-lg border border-slate-200 bg-white hover:shadow-md">
                            <x-product-image class="aspect-4/3" />

                            <div class="flex grow flex-col gap-1 p-4">
                                <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">{{ $product->category->name }}</p>
                                <h2 class="font-semibold group-hover:text-indigo-600">{{ $product->name }}</h2>
                                <p class="mt-auto pt-2">
                                    <span class="text-sm text-slate-500">from</span>
                                    <span class="font-semibold">{{ $market->formatPrice($product->lowestPriceIn($market->currency)) }}</span>
                                </p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{ $products->links() }}
        @endif
    </div>
</x-layout>
