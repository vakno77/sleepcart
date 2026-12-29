<svg
    viewBox="0 0 240 264"
    role="img"
    aria-label="{{ $product->name }}, {{ $width }} by {{ $height }} cm, seen from above on a 160 by 200 cm bed"
    {{ $attributes->merge(['class' => 'block bg-sheet']) }}
>
    {{-- The bed --}}
    <rect x="34" y="10" width="172" height="7" rx="2" fill="#1b2340" />
    <rect x="40" y="20" width="160" height="200" rx="5" fill="#fff" fill-opacity=".55" stroke="#1b2340" stroke-opacity=".35" stroke-dasharray="3 3" />

    {{-- The product --}}
    <g stroke="#1b2340" stroke-width="1.5">
        @if ($hasPillow)
            <rect x="85" y="26" width="70" height="50" rx="9" fill="url(#fabric-{{ $pattern }})" />
        @endif
        <rect x="{{ $left }}" y="{{ $top }}" width="{{ $width }}" height="{{ $height }}" rx="{{ $height < 100 ? 9 : 5 }}" fill="url(#fabric-{{ $pattern }})" />
    </g>

    @if ($dimensions)
        <g fill="#1b2340" font-size="9" font-weight="600" text-anchor="middle">
            <text x="120" y="{{ $top + $height + 11 }}">{{ $width }} cm</text>
            <text transform="translate({{ $left + $width + 11 }} {{ $top + $height / 2 }}) rotate(-90)">{{ $height }} cm</text>
        </g>
    @endif
</svg>
