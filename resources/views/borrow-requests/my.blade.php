<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
            {{ __('My Requests') }}
        </h2>
    </x-slot>

    @php
        // Band color for each request status (presentation only).
        $statusColor = [
            'pending' => 'orange', 'approved' => 'emerald', 'borrowed' => 'blue',
            'rejected' => 'red', 'returned' => 'teal', 'cancelled' => 'neutral',
        ];
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- Errors thrown by the service (e.g. "Only pending requests can be cancelled"). --}}
            @if ($errors->any())
                <div class="rounded-lg bg-red-600 p-4 font-mono text-sm text-white">
                    @foreach ($errors->all() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            @include('borrow-requests._filter', ['statuses' => $statuses, 'action' => route('borrow-requests.my')])

            @if ($requests->isEmpty())
                <div class="rounded-lg border border-neutral-700 p-12 text-center text-neutral-400">
                    <p class="font-serif text-2xl text-neutral-200">No borrow requests yet.</p>
                    <p class="mt-1 text-sm">Open an item and press "Send request" to borrow it.</p>
                    <a href="{{ route('items.index') }}" class="mt-4 inline-block font-mono text-xs uppercase tracking-wider text-white underline">Browse items &rarr;</a>
                </div>
            @else
                <div>
                    @foreach ($requests as $borrowRequest)
                        <x-tab-panel :title="$borrowRequest->item->name"
                                     :color="$statusColor[$borrowRequest->status->value]"
                                     :stacked="! $loop->first"
                                     :in-stack="true"
                                     :collapsible="true"
                                     :open="$borrowRequest->status === \App\Enums\BorrowStatus::Pending"
                                     :offset="($loop->index % 4) * 18">
                            <x-slot name="meta">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span>
                                        {{ $borrowRequest->item->organization->name }} &rarr; {{ $borrowRequest->borrowerOrganization->name }}
                                        &middot;
                                        {{ $borrowRequest->start_date->format('d M') }} &ndash; {{ $borrowRequest->end_date->format('d M Y') }}
                                    </span>
                                    <span class="flex items-center gap-2">
                                        {{-- isOverdue() is computed on page load, never stored in the database. --}}
                                        @if ($borrowRequest->isOverdue())
                                            <span class="rounded-full bg-black/40 px-2 py-0.5">Overdue</span>
                                        @endif
                                        <span class="rounded-full border border-current px-2 py-0.5">{{ $borrowRequest->status->label() }}</span>
                                    </span>
                                </div>
                            </x-slot>

                            <dl class="grid gap-3 font-mono text-xs sm:grid-cols-3">
                                <div>
                                    <dt class="uppercase opacity-60">Dates</dt>
                                    <dd>{{ $borrowRequest->start_date->format('d M Y') }} &ndash; {{ $borrowRequest->end_date->format('d M Y') }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="uppercase opacity-60">Purpose</dt>
                                    <dd>{{ $borrowRequest->purpose }}</dd>
                                </div>
                            </dl>

                            {{-- Shown only when the admin rejected the request and gave a reason. --}}
                            @if ($borrowRequest->rejection_reason)
                                <p class="mt-4 rounded-lg bg-black/25 p-3 font-mono text-xs">
                                    <span class="uppercase opacity-60">Rejection reason:</span> {{ $borrowRequest->rejection_reason }}
                                </p>
                            @endif

                            {{-- BorrowRequestPolicy::cancel: only the borrower, only while still pending. --}}
                            @can('cancel', $borrowRequest)
                                <form method="POST" action="{{ route('borrow-requests.cancel', $borrowRequest) }}"
                                      class="mt-4" onsubmit="return confirm('Cancel this request?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-full bg-black/30 px-4 py-1.5 font-mono text-xs uppercase tracking-wider transition hover:bg-black/50">
                                        Cancel request
                                    </button>
                                </form>
                            @endcan
                        </x-tab-panel>
                    @endforeach
                </div>

                {{ $requests->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
