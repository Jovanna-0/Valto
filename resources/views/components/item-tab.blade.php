{{--
    One catalog item drawn as a stacked folder tab (design reference: the Pinterest "table of contents" pin).
    Click the tab or the colored strip to open it and read the details.
    The color comes from the item's category, so items of the same category share a color.
    Usage: <x-item-tab :item="$item" :index="$loop->index" />
--}}
@props(['item', 'index' => 0])

@php
    // Full class strings so Tailwind can find them. Each entry is: background + text color.
    $palette = [
        'bg-rose-800 text-white',
        'bg-orange-500 text-white',
        'bg-teal-700 text-white',
        'bg-red-600 text-white',
        'bg-purple-800 text-white',
        'bg-blue-600 text-white',
        'bg-pink-600 text-white',
        'bg-yellow-400 text-neutral-900',
        'bg-emerald-600 text-white',
        'bg-indigo-600 text-white',
    ];

    // The same category name always gives the same color.
    $color = $palette[crc32(strtolower($item->category)) % count($palette)];

    // Contrasting status dot color so availability stands out regardless of the category tab color.
    $statusDot = [
        'available' => 'bg-emerald-400',
        'borrowed' => 'bg-blue-400',
        'maintenance' => 'bg-yellow-400',
        'damaged' => 'bg-red-500',
    ];

    // Move the tab sideways a little for each item, like the staggered tabs in the reference.
    $tabOffset = ($index % 4) * 18;
@endphp

<section x-data="{ open: {{ $index === 0 ? 'true' : 'false' }} }" @class(['relative', '-mt-9' => $index > 0])>
    {{-- The raised tab with the item name --}}
    <div class="relative z-10 h-9" style="margin-left: {{ $tabOffset }}%">
        <button type="button" @click="open = ! open" :aria-expanded="open"
                class="inline-flex h-9 max-w-full items-center rounded-t-2xl px-6 font-serif text-lg transition hover:brightness-110 {{ $color }}">
            <span class="truncate">{{ $item->name }}</span>
        </button>
    </div>

    {{-- The colored band: always shows a summary strip, opens to show the details --}}
    <div class="rounded-t-lg px-6 pb-16 pt-3 {{ $color }}">
        <button type="button" @click="open = ! open"
                class="flex w-full items-center justify-between gap-4 text-left font-mono text-xs uppercase tracking-wider opacity-90">
            <span>{{ $item->organization->name }} &middot; {{ $item->category }}</span>
            <span class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-900/85 px-2.5 py-0.5 text-white ring-1 ring-white/20">
                    <span class="h-2 w-2 rounded-full {{ $statusDot[$item->status->value] ?? 'bg-neutral-400' }}"></span>
                    {{ $item->status->label() }}
                </span>
                <span class="transition-transform duration-200" :class="open ? 'rotate-180' : ''">&#9662;</span>
            </span>
        </button>

        <div x-show="open" x-transition.opacity.duration.200ms x-cloak>
            <div class="mt-5 grid gap-6 sm:grid-cols-[10rem_1fr]">
                {{-- Photo, or an empty block when the item has none --}}
                <div class="h-40 w-40 overflow-hidden rounded-lg bg-black/20">
                    @if ($item->photoUrl())
                        <img src="{{ $item->photoUrl() }}" alt="{{ $item->name }}" loading="lazy" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center font-mono text-xs uppercase opacity-60">No photo</div>
                    @endif
                </div>

                <div class="space-y-4">
                    <dl class="grid gap-x-8 gap-y-3 font-mono text-xs sm:grid-cols-2">
                        <div>
                            <dt class="uppercase opacity-60">Location</dt>
                            <dd>{{ $item->location ?: 'Not specified' }}</dd>
                        </div>
                        <div>
                            <dt class="uppercase opacity-60">Condition</dt>
                            <dd>{{ $item->condition_notes ?: 'No notes' }}</dd>
                        </div>
                    </dl>

                    <p class="max-w-prose font-mono text-xs leading-relaxed">{{ \Illuminate\Support\Str::limit($item->description ?: 'No description.', 220) }}</p>

                    <a href="{{ route('items.show', $item) }}"
                       class="inline-flex items-center rounded-full bg-black/25 px-4 py-1.5 text-sm font-semibold transition hover:bg-black/40">
                        Open item &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
