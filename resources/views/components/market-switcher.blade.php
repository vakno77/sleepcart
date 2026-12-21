<details class="relative">
    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">
        <span class="font-medium">{{ $current->name }}</span>
        <span class="text-slate-500">{{ $current->currency }}</span>
        <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
        </svg>
    </summary>

    <ul class="absolute right-0 z-10 mt-2 w-56 rounded-md border border-slate-200 bg-white py-1 shadow-lg">
        @foreach ($markets as $item)
            <li>
                <a
                    href="{{ $item['url'] }}"
                    @class([
                        'flex justify-between px-4 py-2 text-sm hover:bg-slate-50',
                        'font-semibold text-indigo-600' => $item['market']->is($current),
                    ])
                    @if ($item['market']->is($current)) aria-current="true" @endif
                >
                    <span>{{ $item['market']->name }}</span>
                    <span class="text-slate-500">{{ $item['market']->currency }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</details>
