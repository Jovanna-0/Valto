<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
            {{ __('Damage Reports') }}
        </h2>
    </x-slot>

    @php
        $input = 'mt-1 block w-full rounded-md border-neutral-700 bg-neutral-900 text-sm text-neutral-100 shadow-sm focus:border-white focus:ring-white';
        // Band color for a report: resolved is green, open ones follow their severity (presentation only).
        $severityColor = ['minor' => 'blue', 'moderate' => 'orange', 'severe' => 'red'];
        $pill = 'rounded-full bg-black/30 px-4 py-1.5 font-mono text-xs uppercase tracking-wider transition hover:bg-black/50';
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- Submit form. Hidden until "New report" is pressed, or opened automatically on validation errors / quick link from an item page. --}}
            <div x-data="{ open: {{ ($errors->any() || $preselectedItemId) ? 'true' : 'false' }} }">
                <x-tab-panel title="Report damage" color="red" band="neutral">
                    <div class="flex items-center justify-between gap-4">
                        <p class="font-mono text-xs text-neutral-400">Found something broken? Tell the owning organization.</p>
                        <button type="button" @click="open = ! open"
                                class="shrink-0 rounded-md bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-900 transition hover:bg-neutral-200"
                                x-text="open ? 'Close' : 'New report'">New report</button>
                    </div>

                    <form x-show="open" x-transition x-cloak method="POST" action="{{ route('damage-reports.store') }}"
                          enctype="multipart/form-data" class="mt-6 space-y-5 border-t border-neutral-700 pt-6">
                        @csrf

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <x-input-label for="item_id" value="Item" />
                                <select id="item_id" name="item_id" required class="{{ $input }}">
                                    <option value="">Choose an item...</option>
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}" @selected((int) old('item_id', $preselectedItemId) === $item->id)>{{ $item->name }} ({{ $item->organization->name }})</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('item_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="borrow_request_id" value="Related borrowing (optional)" />
                                <select id="borrow_request_id" name="borrow_request_id" class="{{ $input }}">
                                    <option value="">Not linked to a borrowing</option>
                                    @foreach ($borrowRequests as $borrowRequest)
                                        <option value="{{ $borrowRequest->id }}" @selected((int) old('borrow_request_id') === $borrowRequest->id)>
                                            {{ $borrowRequest->item->name }} - {{ $borrowRequest->borrowerOrganization->name }}
                                            ({{ $borrowRequest->start_date->format('d M') }} to {{ $borrowRequest->end_date->format('d M') }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('borrow_request_id')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="severity" value="Severity" />
                            <select id="severity" name="severity" required class="{{ $input }}">
                                @foreach ($severities as $severity)
                                    <option value="{{ $severity->value }}" @selected(old('severity') === $severity->value)>{{ ucfirst($severity->value) }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 font-mono text-xs text-neutral-500">Moderate and severe damage stop the item from being borrowed until it is fixed.</p>
                            <x-input-error :messages="$errors->get('severity')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="description" value="What happened?" />
                            <textarea id="description" name="description" rows="3" required class="{{ $input }}">{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="photo" value="Photo (optional, max 3 MB)" />
                            <input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp"
                                   class="mt-2 block w-full text-sm text-neutral-400 file:mr-4 file:rounded-md file:border-0 file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-neutral-900 hover:file:bg-neutral-200">
                            <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                        </div>

                        <x-primary-button>Submit report</x-primary-button>
                    </form>
                </x-tab-panel>
            </div>

            {{-- Status filter (open / resolved). --}}
            <form method="GET" action="{{ route('damage-reports.index') }}" class="flex flex-wrap items-center gap-3">
                <select name="status"
                        class="rounded-md border-neutral-700 bg-neutral-800 text-sm text-neutral-100 shadow-sm focus:border-white focus:ring-white">
                    <option value="">All reports</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ ucfirst($status->value) }}</option>
                    @endforeach
                </select>
                <button class="rounded-md bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-900 transition hover:bg-neutral-200">Filter</button>
                <a href="{{ route('damage-reports.index') }}" class="text-xs font-semibold uppercase tracking-widest text-neutral-400 hover:text-white">Reset</a>
            </form>

            {{-- Report list: a stack of colored tabs --}}
            @if ($reports->isEmpty())
                <div class="rounded-lg border border-neutral-700 p-12 text-center text-neutral-400">
                    <p class="font-serif text-2xl text-neutral-200">No damage reports.</p>
                    <p class="mt-1 text-sm">That's good news.</p>
                </div>
            @else
                <div>
                    @foreach ($reports as $report)
                        @php
                            $isResolved = $report->status === \App\Enums\DamageReportStatus::Resolved;
                            $color = $isResolved ? 'emerald' : $severityColor[$report->severity->value];
                        @endphp

                        <x-tab-panel :title="$report->item->name" :color="$color" :stacked="! $loop->first" :in-stack="true" :collapsible="true" :open="! $isResolved" :offset="($loop->index % 4) * 18">
                            <x-slot name="meta">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span>{{ $report->item->organization->name }} &middot; {{ $report->reporter->name }} &middot; {{ $report->created_at->format('d M Y') }}</span>
                                    <span class="flex items-center gap-2">
                                        <span class="rounded-full border border-current px-2 py-0.5">{{ ucfirst($report->severity->value) }}</span>
                                        <span class="rounded-full bg-black/30 px-2 py-0.5">{{ ucfirst($report->status->value) }}</span>
                                    </span>
                                </div>
                            </x-slot>

                            <p class="whitespace-pre-line font-mono text-xs leading-relaxed">{{ $report->description }}</p>

                            @if ($report->photoUrl())
                                <a href="{{ $report->photoUrl() }}" target="_blank" rel="noopener">
                                    <img src="{{ $report->photoUrl() }}" alt="Damage photo" loading="lazy" class="mt-4 h-32 w-32 rounded-lg object-cover transition hover:opacity-90">
                                </a>
                            @endif

                            @if ($isResolved)
                                <p class="mt-4 rounded-lg bg-black/25 p-3 font-mono text-xs">
                                    <span class="uppercase opacity-60">Resolved</span>
                                    @if ($report->resolver) by {{ $report->resolver->name }} @endif
                                    @if ($report->resolved_at) on {{ $report->resolved_at->format('d M Y') }} @endif
                                    @if ($report->resolution_notes) &mdash; {{ $report->resolution_notes }} @endif
                                </p>
                            @else
                                {{-- DamageReportPolicy::resolve: only an admin of the item's owning organization. --}}
                                @can('resolve', $report)
                                    <form method="POST" action="{{ route('damage-reports.resolve', $report) }}" class="mt-4 space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <textarea name="resolution_notes" rows="2" placeholder="How was it fixed? (optional)"
                                                  class="block w-full rounded-md border-white/30 bg-black/25 font-mono text-xs text-white placeholder-white/60 focus:border-white focus:ring-white"></textarea>
                                        <button class="{{ $pill }}">Mark resolved</button>
                                    </form>
                                @endcan
                            @endif
                        </x-tab-panel>
                    @endforeach
                </div>

                {{ $reports->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
