<x-layout :title="$product->name">
    <x-fabric-patterns />

    <nav aria-label="Breadcrumb" class="mb-6">
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="link">All {{ Str::lower($product->category->name) }}</a>
    </nav>

    <div class="grid items-start gap-8 md:grid-cols-2 lg:gap-14">
        @if ($product->variants->isNotEmpty())
            <figure class="flex flex-col gap-3">
                <x-product-drawing :product="$product" :dimensions="true" />
                <figcaption>Drawn to scale on a 160&nbsp;×&nbsp;200&nbsp;cm bed.</figcaption>
            </figure>
        @endif

        <div class="flex flex-col gap-8">
            <div class="flex flex-col gap-4">
                <h1 class="text-4xl leading-tight font-bold tracking-tight text-balance">{{ $product->name }}</h1>
                <p class="max-w-prose text-lg">{{ $product->description }}</p>
            </div>

            @error('variant_id')
                <p class="notice border-alert" role="alert">{{ $message }}</p>
            @enderror

            @if ($product->variants->isEmpty())
                <p class="notice">This product is not available in {{ $market->name }}.</p>
            @else
                <ul class="border-t-2 border-ink">
                    @foreach ($product->variants as $variant)
                        <li class="flex items-center gap-4 border-b border-ink/25 py-3">
                            <div class="grow">
                                <p class="font-semibold">{{ $variant->sizeLabel() }}@if ($variant->firmness), {{ Str::lower($variant->firmness->name) }}@endif</p>
                                @if (! $variant->isInStock())
                                    <p class="text-alert">Sold out</p>
                                @elseif ($variant->isLowOnStock())
                                    <p class="font-semibold">Only {{ $variant->stock }} left</p>
                                @else
                                    <p>In stock</p>
                                @endif
                            </div>

                            <p class="text-lg font-semibold">{{ $market->formatPrice($variant->priceIn($market->currency)) }}</p>

                            <div class="w-20 shrink-0 text-right">
                                @if ($variant->isInStock())
                                    <form method="POST" action="{{ route('cart.items.store') }}">
                                        @csrf
                                        <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                        <button type="submit" class="button w-full px-3 py-2.5">
                                            Add<span class="sr-only"> {{ $variant->sizeLabel() }}{{ $variant->firmness ? ', '.Str::lower($variant->firmness->name) : '' }} to cart</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-layout>
