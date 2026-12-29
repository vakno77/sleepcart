@props(['categories'])

{{-- A bed with its layers folded back. Each layer opens its category; categories that do not exist are skipped. --}}
@php($layers = [
    'mattresses' => ['shape' => 'M20 20H452Q460 20 460 28V212Q460 220 452 220H20Z', 'fabric' => 'ticking-flat', 'x' => 428],
    'toppers' => ['shape' => 'M20 20H392V220H20Z', 'fabric' => 'foam-pale', 'x' => 358],
    'duvets' => ['shape' => 'M20 12H318Q324 12 324 18V222Q324 228 318 228H20Z', 'fabric' => 'quilt', 'x' => 268],
    'bed-linen' => ['shape' => 'M20 12H210V228H20Z', 'fabric' => 'check', 'x' => 174],
])

<svg viewBox="0 0 480 240" {{ $attributes->merge(['class' => 'block w-full']) }} role="group" aria-label="Shop by part of the bed">
    <rect x="6" y="8" width="9" height="224" rx="2" fill="#1b2340" />
    <defs>
        <pattern id="fabric-ticking-flat" width="12" height="12" patternUnits="userSpaceOnUse" patternTransform="rotate(90)">
            <rect width="12" height="12" fill="#fff" />
            <path d="M3 0V12" stroke="#274690" stroke-width="2.5" />
            <path d="M7 0V12M9 0V12" stroke="#274690" stroke-width="1" />
        </pattern>
        <pattern id="fabric-foam-pale" width="20" height="10" patternUnits="userSpaceOnUse">
            <rect width="20" height="10" fill="#fdf3d2" />
            <path d="M0 5Q5 0 10 5T20 5" fill="none" stroke="#1b2340" stroke-width="1" />
        </pattern>
    </defs>

    @foreach ($layers as $slug => $layer)
        @if ($category = $categories->firstWhere('slug', $slug))
            <a href="{{ route('products.index', ['category' => $slug]) }}" class="group">
                <path d="{{ $layer['shape'] }}" fill="url(#fabric-{{ $layer['fabric'] }})" stroke="#1b2340" stroke-width="2" />
                <g transform="translate({{ $layer['x'] }} 120) rotate(-90)">
                    <rect x="-92" y="-15" width="184" height="30" rx="4" class="fill-white group-hover:fill-ink" />
                    <text y="7" text-anchor="middle" font-size="20" font-weight="600" class="fill-ink group-hover:fill-white">{{ $category->name }}</text>
                </g>
            </a>
        @endif
    @endforeach

    @if ($category = $categories->firstWhere('slug', 'pillows'))
        <a href="{{ route('products.index', ['category' => 'pillows']) }}" class="group">
            @foreach ([24, 126] as $y)
                <rect x="28" y="{{ $y }}" width="104" height="90" rx="16" stroke="#1b2340" stroke-width="2" class="fill-white group-hover:fill-ink" />
            @endforeach
            <text x="80" y="76" text-anchor="middle" font-size="20" font-weight="600" class="fill-ink group-hover:fill-white">{{ $category->name }}</text>
        </a>
    @endif
</svg>
