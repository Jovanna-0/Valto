<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
            {{ __('Incoming Requests') }}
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

            {{-- Errors thrown by the service (e.g. "Only pending requests can be approved"). --}}
            @if ($errors->any())
                <div class="rounded-lg bg-red-600 p-4 font-mono text-sm text-white">
                    @foreach ($errors->all() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            @include('borrow-requests._filter', ['statuses' => $statuses, 'action' => route('borrow-requests.incoming')])

            @if ($requests->isEmpty())
                <div class="rounded-lg border border-neutral-700 p-12 text-center text-neutral-400">
                    <p class="font-serif text-2xl text-neutral-200">No incoming requests.</p>
                    <p class="mt-1 text-sm">Requests for your organization's items will show up here.</p>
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
                                        {{ $borrowRequest->borrower->name }} ({{ $borrowRequest->borrowerOrganization->name }})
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

                            {{--
                                Which button appears depends on the request's status (its lifecycle):
                                pending -> approve / reject, approved -> mark picked up, borrowed -> confirm return.
                                The controller still checks BorrowRequestPolicy on every action.
                            --}}
                            @php
                                $pill = 'rounded-full bg-black/30 px-4 py-1.5 font-mono text-xs uppercase tracking-wider transition hover:bg-black/50';
                            @endphp

                            @if ($borrowRequest->status === \App\Enums\BorrowStatus::Pending)
                                {{-- Alpine: "rejecting" toggles the reason box without reloading the page. --}}
                                <div x-data="{ rejecting: false }" class="mt-4">
                                    <div class="flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('borrow-requests.approve', $borrowRequest) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="{{ $pill }}">Approve</button>
                                        </form>

                                        <button type="button" @click="rejecting = ! rejecting" class="{{ $pill }}">Reject</button>
                                    </div>

                                    <form x-show="rejecting" x-transition x-cloak method="POST"
                                          action="{{ route('borrow-requests.reject', $borrowRequest) }}" class="mt-3 space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <textarea name="rejection_reason" rows="2" placeholder="Reason (optional)"
                                                  class="block w-full rounded-md border-white/30 bg-black/25 font-mono text-xs text-white placeholder-white/60 focus:border-white focus:ring-white"></textarea>
                                        <button class="{{ $pill }}">Confirm reject</button>
                                    </form>
                                </div>
                            @elseif ($borrowRequest->status === \App\Enums\BorrowStatus::Approved)
                                <form method="POST" action="{{ route('borrow-requests.pickup', $borrowRequest) }}" class="mt-4">
                                    @csrf
                                    @method('PATCH')
                                    <button class="{{ $pill }}">Mark picked up</button>
                                </form>
                            @elseif ($borrowRequest->status === \App\Enums\BorrowStatus::Borrowed)
                                <form method="POST" action="{{ route('borrow-requests.return', $borrowRequest) }}" class="mt-4">
                                    @csrf
                                    @method('PATCH')
                                    <button class="{{ $pill }}">Confirm return</button>
                                </form>
                            @endif
                        </x-tab-panel>
                    @endforeach
                </div>

                {{ $requests->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
