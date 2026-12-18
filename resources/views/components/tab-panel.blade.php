{{--
    The site's main building block, taken from the design reference: a colored band with a raised tab on top.
      title   text shown on the tab
      color   color of the tab (and of the band, unless "band" is given)
      band    color of the band only. Use "neutral" for forms and tables so the text stays easy to read.
      seed    optional text (e.g. an item's category): the same text always picks the same color
      offset  how far the tab is pushed to the right, in percent (staggered tabs look like the reference)
      stacked true to overlap the previous panel, so a list of panels becomes a stack of folder tabs
      inStack true for every panel of a stack (including the first): leaves room for the next tab that overlaps it
      collapsible true to let the user open and close the body by clicking the tab or the meta line
      open    whether a collapsible panel starts open
    Slots: the default slot is the body, the optional "meta" slot is a small monospace line above the body.
--}}
@props(['title', 'color' => 'blue', 'band' => null, 'seed' => null, 'offset' => 0, 'stacked' => false, 'inStack' => false, 'collapsible' => false, 'open' => true])

@php
    // Full class strings so Tailwind can find them. Each entry is: background + text color.
    $colors = [
        'rose'    => 'bg-rose-800 text-white',
        'orange'  => 'bg-orange-500 text-white',
        'teal'    => 'bg-teal-700 text-white',
        'red'     => 'bg-red-600 text-white',
        'purple'  => 'bg-purple-800 text-white',
        'blue'    => 'bg-blue-600 text-white',
        'pink'    => 'bg-pink-600 text-white',
        'yellow'  => 'bg-yellow-400 text-neutral-900',
        'emerald' => 'bg-emerald-600 text-white',
        'indigo'  => 'bg-indigo-600 text-white',
        'neutral' => 'bg-neutral-800 text-neutral-100',
    ];

    if ($seed !== null) {
        $keys = array_values(array_diff(array_keys($colors), ['neutral']));
        $color = $keys[crc32(strtolower($seed)) % count($keys)];
    }

    $tabClass = $colors[$color] ?? $colors['blue'];
    $bandClass = $colors[$band ?? $color] ?? $tabClass;
@endphp

{{-- "panelOpen" has its own name so it never clashes with an "open" variable on a parent element. --}}
<section x-data="{ panelOpen: {{ $open ? 'true' : 'false' }} }" {{ $attributes->class(['relative', '-mt-9' => $stacked]) }}>
    <div class="relative z-10 h-9" style="margin-left: {{ $offset }}%">
        @if ($collapsible)
            <button type="button" @click="panelOpen = ! panelOpen" :aria-expanded="panelOpen"
                    class="inline-flex h-9 max-w-full items-center rounded-t-2xl px-6 font-serif text-lg font-semibold transition hover:brightness-110 {{ $tabClass }}">
                <span class="truncate">{{ $title }}</span>
            </button>
        @else
            <div class="inline-flex h-9 max-w-full items-center rounded-t-2xl px-6 font-serif text-lg font-semibold {{ $tabClass }}">
                <span class="truncate">{{ $title }}</span>
            </div>
        @endif
    </div>

    {{-- A stack needs extra room at the bottom, because the next tab overlaps this band by 36px. --}}
    <div class="rounded-t-lg px-6 pt-4 {{ ($stacked || $inStack) ? 'pb-16' : 'rounded-b-lg pb-6' }} {{ $bandClass }}">
        @isset($meta)
            <div @if ($collapsible) @click="panelOpen = ! panelOpen" class="mb-4 flex cursor-pointer items-center gap-3 font-mono text-xs uppercase tracking-wider opacity-90"
                 @else class="mb-4 font-mono text-xs uppercase tracking-wider opacity-90" @endif>
                <div class="flex-1">{{ $meta }}</div>
                @if ($collapsible)
                    <span class="transition-transform duration-200" :class="panelOpen ? 'rotate-180' : ''">&#9662;</span>
                @endif
            </div>
        @endisset

        <div x-show="panelOpen" x-transition.opacity.duration.200ms x-cloak>
            {{ $slot }}
        </div>
    </div>
</section>
