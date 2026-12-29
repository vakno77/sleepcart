@props(['title' => null])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-white font-sans text-ink antialiased">
        <a href="#content" class="sr-only focus:not-sr-only focus:bg-white focus:p-3">Skip to content</a>

        <header class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-5">
            <a href="{{ route('products.index') }}" class="text-2xl font-bold tracking-tight">SleepCart</a>

            <div class="flex items-center gap-5">
                <x-market-switcher :current="$currentMarket" />

                <a href="{{ route('cart.show') }}" class="flex items-center gap-2 font-semibold hover:underline">
                    Cart
                    <span class="min-w-7 rounded-md bg-blanket px-2 py-0.5 text-center" aria-label="{{ $cartQuantity }} items">{{ $cartQuantity }}</span>
                </a>
            </div>
        </header>

        {{ $hero ?? '' }}

        <main id="content" class="mx-auto w-full max-w-6xl grow px-4 pt-8 pb-20">
            {{ $slot }}
        </main>

        <footer class="bg-sheet">
            <p class="mx-auto max-w-6xl px-4 py-6">
                Prices in {{ $currentMarket->currency }} include {{ $currentMarket->vatPercentage() }}% VAT for {{ $currentMarket->name }}.
            </p>
        </footer>
    </body>
</html>
