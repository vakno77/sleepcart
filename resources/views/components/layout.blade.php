@props(['title' => null])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-stone-50 font-sans text-slate-900 antialiased">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                <a href="{{ route('products.index') }}" class="text-xl font-semibold tracking-tight">
                    Sleep<span class="text-indigo-600">Cart</span>
                </a>

                <div class="flex items-center gap-3">
                    <x-market-switcher :current="$currentMarket" />

                    <a href="{{ route('cart.show') }}" class="flex items-center gap-2 rounded-md bg-slate-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-700">
                        Cart
                        <span class="rounded-full bg-white/20 px-2 text-xs" aria-label="{{ $cartQuantity }} items">{{ $cartQuantity }}</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl grow px-4 py-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-slate-500">
                Prices in {{ $currentMarket->currency }} include {{ $currentMarket->vatPercentage() }}% VAT for {{ $currentMarket->name }}.
            </div>
        </footer>
    </body>
</html>
