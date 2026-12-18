{{--
    Flash alerts: shows the one-time messages the controllers put in the session,
    e.g. redirect()->route('items.index')->with('success', 'Item created.').
    Supported keys (from the README): success, error, warning.
    Each message is a bold colored toast (like the tabs in the design) that slides in, then fades after 4 seconds.
    Alpine.js only handles the animation; the message text comes from the controller.
--}}
@php
    // Full class strings are written out (not built dynamically) so Tailwind can find them.
    $styles = [
        'success' => 'bg-emerald-600 text-white',
        'error'   => 'bg-red-600 text-white',
        'warning' => 'bg-yellow-400 text-neutral-900',
    ];
@endphp

<div class="fixed top-4 right-4 z-50 w-full max-w-sm space-y-2 px-4 sm:px-0">
    @foreach ($styles as $type => $classes)
        @if (session($type))
            <div x-data="{ show: true }"
                 x-init="setTimeout(() => show = false, 4000)"
                 x-show="show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-x-8"
                 x-transition:enter-end="opacity-100 translate-x-0"
                 x-transition:leave="transition ease-in duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 role="alert"
                 class="flex items-start justify-between gap-3 rounded-lg p-4 shadow-xl {{ $classes }}">
                <p class="font-mono text-sm">{{ session($type) }}</p>

                <button type="button" @click="show = false" class="text-lg leading-none opacity-70 hover:opacity-100" aria-label="Close">&times;</button>
            </div>
        @endif
    @endforeach
</div>
