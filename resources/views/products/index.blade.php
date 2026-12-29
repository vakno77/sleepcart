<x-layout :title="$category?->name ?? 'Everything for the bed'">
    @if (! $category && $search === '')
        <x-slot:hero>
            <div class="bg-blanket">
                <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 md:grid-cols-5 md:py-14">
                    <div class="flex flex-col gap-4 md:col-span-2">
                        <h1 class="text-4xl leading-none font-bold tracking-tight text-balance sm:text-5xl lg:text-6xl">Make the bed you want to sleep in</h1>
                        <p class="max-w-sm text-lg">Mattresses, pillows, duvets and linen. Pick a layer of the bed to see what we have.</p>
                    </div>
                    <x-bed-map :categories="$categories" class="md:col-span-3" />
                </div>
            </div>
        </x-slot:hero>
    @endif

    <x-fabric-patterns />

    <div class="flex flex-col gap-10">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <nav aria-label="Categories" class="flex flex-wrap gap-x-6 gap-y-2 text-lg">
                @foreach ([null, ...$categories] as $item)
                    @php($isSelected = $item?->is($category) ?? $category === null)
                    <a
                        href="{{ route('products.index', array_filter(['category' => $item?->slug, 'q' => $search])) }}"
                        @class(['py-1', 'border-b-4 border-ticking font-semibold' => $isSelected, 'hover:underline' => ! $isSelected])
                        @if ($isSelected) aria-current="page" @endif
                    >{{ $item?->name ?? 'All' }}</a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('products.index') }}" role="search" class="flex gap-2">
                @if ($category)
                    <input type="hidden" name="category" value="{{ $category->slug }}">
                @endif
                <label for="q" class="sr-only">Search by name</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Search by name" maxlength="100" class="field lg:w-56">
                <button type="submit" class="button">Search</button>
            </form>
        </div>

        @if ($search !== '')
            <h1 class="text-3xl font-bold tracking-tight">Results for “{{ $search }}”</h1>
        @elseif ($category)
            <h1 class="text-4xl font-bold tracking-tight">{{ $category->name }}</h1>
        @endif

        @if ($products->isEmpty())
            <p class="text-lg">
                No products found.
                <a href="{{ route('products.index') }}" class="link">See everything</a>
            </p>
        @else
            <p>Every product is drawn to scale on the same 160&nbsp;×&nbsp;200&nbsp;cm bed.</p>

            @foreach ($products->groupBy('category_id') as $group)
                <section class="flex flex-col gap-5">
                    @if (! $category || $search !== '')
                        <h2 class="text-3xl font-bold tracking-tight">{{ $group->first()->category->name }}</h2>
                    @endif

                    <ul class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 lg:grid-cols-3">
                        @foreach ($group as $product)
                            <li>
                                <a href="{{ route('products.show', ['product' => $product]) }}" class="group flex flex-col gap-3">
                                    <x-product-drawing :product="$product" aria-hidden="true" />
                                    <span>
                                        <span class="block text-lg leading-snug font-semibold group-hover:underline">{{ $product->name }}</span>
                                        <span>from {{ $market->formatPrice($product->lowestPriceIn($market->currency)) }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            {{ $products->links() }}
        @endif
    </div>
</x-layout>
