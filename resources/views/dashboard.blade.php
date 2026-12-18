<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    @php
        // Tailwind classes for a booking chip, picked by its status (presentation only).
        $chip = [
            'approved' => 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/50 dark:text-green-200',
            'borrowed' => 'bg-blue-100 text-blue-800 hover:bg-blue-200 dark:bg-blue-900/50 dark:text-blue-200',
        ];
        $summary = [
            ['label' => 'Available items', 'color' => 'emerald', 'value' => $availableItemsCount, 'link' => route('items.index', ['status' => 'available'])],
        ];
        if ($isOrgAdmin) {
            $summary[] = ['label' => 'Pending approvals', 'color' => 'orange', 'value' => $pendingApprovalsCount, 'link' => route('borrow-requests.incoming', ['status' => 'pending'])];
        }
        $summary[] = ['label' => 'My active borrowings', 'color' => 'blue', 'value' => $activeBorrowingsCount, 'link' => route('borrow-requests.my', ['status' => 'borrowed'])];
        $summary[] = ['label' => 'Open damage reports', 'color' => 'red', 'value' => $openDamageReportsCount, 'link' => route('damage-reports.index', ['status' => 'open'])];
    @endphp

    {{-- Alpine state for the booking details popup: "selected" is the list of bookings being shown. --}}
    <div class="py-8" x-data="{ selected: [], heading: '' }" @keydown.escape.window="selected = []">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Summary cards: one colored tab each --}}
            <div class="grid gap-6 pt-1 sm:grid-cols-2 {{ $isOrgAdmin ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
                @foreach ($summary as $card)
                    <a href="{{ $card['link'] }}" class="block transition duration-200 hover:-translate-y-1">
                        <x-tab-panel :title="$card['label']" :color="$card['color']" :offset="($loop->index % 3) * 12">
                            <p class="font-serif text-6xl font-semibold leading-none">{{ $card['value'] }}</p>
                            <p class="mt-3 font-mono text-xs uppercase tracking-wider opacity-80">View &rarr;</p>
                        </x-tab-panel>
                    </a>
                @endforeach
            </div>

            {{-- Booking calendar --}}
            <x-tab-panel :title="'Borrowing calendar - '.$calendar['label']" color="indigo" band="neutral">
                <div class="flex flex-wrap items-center justify-end gap-3">

                    {{-- Month navigation: plain links that reload the dashboard with ?month=YYYY-MM. --}}
                    <div class="flex items-center gap-2 text-sm font-semibold">
                        <a href="{{ route('dashboard', ['month' => $calendar['prev']]) }}" class="rounded-md px-3 py-1.5 ring-1 ring-gray-200 hover:bg-gray-50 dark:text-gray-200 dark:ring-neutral-600 dark:hover:bg-neutral-700">&larr; Prev</a>
                        @unless ($calendar['is_current'])
                            <a href="{{ route('dashboard') }}" class="rounded-md px-3 py-1.5 text-indigo-600 ring-1 ring-indigo-200 hover:bg-indigo-50 dark:text-indigo-300 dark:ring-indigo-800">Today</a>
                        @endunless
                        <a href="{{ route('dashboard', ['month' => $calendar['next']]) }}" class="rounded-md px-3 py-1.5 ring-1 ring-gray-200 hover:bg-gray-50 dark:text-gray-200 dark:ring-neutral-600 dark:hover:bg-neutral-700">Next &rarr;</a>
                    </div>
                </div>

                <div class="mt-3 flex gap-4 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-green-200"></span> Approved</span>
                    <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-blue-200"></span> Borrowed</span>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <div class="min-w-[44rem]">
                        {{-- Weekday header --}}
                        <div class="grid grid-cols-7 gap-px text-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                                <div class="py-2">{{ $weekday }}</div>
                            @endforeach
                        </div>

                        {{-- Days --}}
                        <div class="grid grid-cols-7 gap-px overflow-hidden rounded-lg bg-gray-200 ring-1 ring-gray-200 dark:bg-neutral-700 dark:ring-neutral-700">
                            @foreach ($calendar['weeks'] as $week)
                                @foreach ($week as $day)
                                    <div class="min-h-24 p-1.5 {{ $day['in_month'] ? 'bg-white dark:bg-neutral-800' : 'bg-gray-50 dark:bg-neutral-900' }}">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-medium
                                            {{ $day['is_today'] ? 'bg-indigo-600 text-white' : ($day['in_month'] ? 'text-gray-700 dark:text-gray-300' : 'text-gray-400 dark:text-gray-600') }}">
                                            {{ $day['number'] }}
                                        </span>

                                        <div class="mt-1 space-y-1">
                                            @foreach (array_slice($day['bookings'], 0, 2) as $booking)
                                                <button type="button"
                                                        @click="selected = [@js($booking)]; heading = ''"
                                                        class="block w-full truncate rounded px-1.5 py-0.5 text-left text-xs font-medium transition {{ $chip[$booking['status']] }}">
                                                    {{ $booking['item'] }}
                                                </button>
                                            @endforeach

                                            @if (count($day['bookings']) > 2)
                                                <button type="button"
                                                        @click="selected = @js($day['bookings']); heading = @js($day['date_label'])"
                                                        class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-300">
                                                    +{{ count($day['bookings']) - 2 }} more
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </div>
            </x-tab-panel>

            {{-- The same bookings as a list: easier to read on a phone. --}}
            <x-tab-panel :title="'Bookings in '.$calendar['label']" color="teal" band="neutral">

                @forelse ($calendar['bookings'] as $booking)
                    <button type="button" @click="selected = [@js($booking)]; heading = ''"
                            class="mt-3 flex w-full items-center justify-between gap-3 rounded-lg bg-gray-50 px-4 py-3 text-left text-sm transition hover:bg-gray-100 dark:bg-neutral-900 dark:hover:bg-neutral-700">
                        <span>
                            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $booking['item'] }}</span>
                            <span class="block text-gray-500 dark:text-gray-400">{{ $booking['dates'] }} &middot; {{ $booking['borrower_org'] }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2">
                            @if ($booking['overdue'])
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Overdue</span>
                            @endif
                            <x-status-badge :status="$booking['status']" />
                        </span>
                    </button>
                @empty
                    <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">No approved or borrowed items this month.</p>
                @endforelse
            </x-tab-panel>
        </div>

        {{-- Details popup --}}
        <div x-show="selected.length" x-cloak x-transition.opacity
             class="fixed inset-0 z-40 flex items-center justify-center bg-gray-900/60 p-4"
             @click.self="selected = []">
            <div class="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-800">
                <div class="flex items-start justify-between gap-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100" x-text="heading || 'Booking details'"></h3>
                    <button type="button" @click="selected = []" class="text-2xl leading-none text-gray-400 hover:text-gray-600" aria-label="Close">&times;</button>
                </div>

                <div class="mt-4 space-y-4">
                    <template x-for="booking in selected" :key="booking.id">
                        <div class="rounded-lg bg-gray-50 p-4 text-sm dark:bg-neutral-900">
                            <div class="flex items-start justify-between gap-3">
                                <a :href="booking.item_url" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-300" x-text="booking.item"></a>
                                <span class="flex gap-2">
                                    <span x-show="booking.overdue" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Overdue</span>
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                          :class="booking.status === 'borrowed' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'"
                                          x-text="booking.status_label"></span>
                                </span>
                            </div>

                            <dl class="mt-3 space-y-1 text-gray-700 dark:text-gray-300">
                                <div class="flex justify-between gap-4"><dt class="text-gray-500">Dates</dt><dd x-text="booking.dates"></dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-gray-500">Owned by</dt><dd x-text="booking.owner"></dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-gray-500">Borrowed by</dt><dd x-text="booking.borrower_org"></dd></div>
                                <div class="flex justify-between gap-4" x-show="booking.borrower"><dt class="text-gray-500">Person</dt><dd x-text="booking.borrower"></dd></div>
                                <div x-show="booking.purpose"><dt class="text-gray-500">Purpose</dt><dd class="mt-0.5" x-text="booking.purpose"></dd></div>
                            </dl>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
