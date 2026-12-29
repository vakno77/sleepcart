<details class="relative">
    <summary class="cursor-pointer rounded-md py-1 hover:underline">
        <span class="sr-only">Deliver to</span>
        {{ $current->name }}
        <span class="hidden sm:inline">({{ $current->currency }})</span>
    </summary>

    <ul class="absolute right-0 z-10 mt-2 w-60 border-2 border-ink bg-white">
        @foreach ($markets as $item)
            <li>
                <a
                    href="{{ $item['url'] }}"
                    @class([
                        'flex justify-between px-4 py-2.5 hover:bg-sheet',
                        'bg-blanket font-semibold hover:bg-blanket' => $item['market']->is($current),
                    ])
                    @if ($item['market']->is($current)) aria-current="true" @endif
                >
                    <span>{{ $item['market']->name }}</span>
                    <span>{{ $item['market']->currency }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</details>
