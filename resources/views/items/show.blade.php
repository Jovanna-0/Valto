<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">{{ $item->name }}</h2>
            <a href="{{ route('items.index') }}" class="font-mono text-xs uppercase tracking-wider text-neutral-400 hover:text-white">&larr; Back to items</a>
        </div>
    </x-slot>

    @php
        $pill = 'inline-flex items-center rounded-full bg-black/30 px-4 py-1.5 font-mono text-xs uppercase tracking-wider transition hover:bg-black/50';
        $input = 'mt-1 block w-full rounded-md border-neutral-700 bg-neutral-900 text-sm text-neutral-100 shadow-sm focus:border-white focus:ring-white';
        $statusDot = [
            'available' => 'bg-emerald-400',
            'borrowed' => 'bg-blue-400',
            'maintenance' => 'bg-yellow-400',
            'damaged' => 'bg-red-500',
        ];
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-8 lg:grid-cols-3">

            {{-- LEFT: item details. The band color comes from the category, like in the items list. --}}
            <div class="space-y-8 lg:col-span-2">
                <x-tab-panel :title="$item->category" :seed="$item->category">
                    <x-slot name="meta">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span>Owned by {{ $item->organization->name }}</span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-900/85 px-2.5 py-0.5 text-white ring-1 ring-white/20">
                                <span class="h-2 w-2 rounded-full {{ $statusDot[$item->status->value] ?? 'bg-neutral-400' }}"></span>
                                {{ $item->status->label() }}
                            </span>
                        </div>
                    </x-slot>

                    <div class="grid gap-6 sm:grid-cols-[14rem_1fr]">
                        <div class="h-56 w-full overflow-hidden rounded-lg bg-black/20 sm:w-56">
                            @if ($item->photoUrl())
                                <img src="{{ $item->photoUrl() }}" alt="{{ $item->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center font-mono text-xs uppercase opacity-60">No photo</div>
                            @endif
                        </div>

                        <div class="space-y-4">
                            <dl class="grid gap-4 font-mono text-xs sm:grid-cols-2">
                                <div>
                                    <dt class="uppercase opacity-60">Location</dt>
                                    <dd>{{ $item->location ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="uppercase opacity-60">Condition notes</dt>
                                    <dd>{{ $item->condition_notes ?: '-' }}</dd>
                                </div>
                            </dl>

                            <div>
                                <h3 class="font-mono text-xs uppercase opacity-60">Description</h3>
                                <p class="mt-1 whitespace-pre-line font-mono text-xs leading-relaxed">{{ $item->description ?: 'No description.' }}</p>
                            </div>

                            {{-- Edit / delete are only shown to the owning organization's admins (ItemPolicy); any signed-in user can report damage. --}}
                            <div class="flex flex-wrap gap-3 pt-2">
                                @can('update', $item)
                                    <a href="{{ route('items.edit', $item) }}" class="{{ $pill }}">Edit</a>
                                @endcan
                                @can('delete', $item)
                                    <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-item-deletion')" class="{{ $pill }}">Delete</button>
                                @endcan
                                @can('create', \App\Models\DamageReport::class)
                                    <a href="{{ route('damage-reports.index', ['item_id' => $item->id]) }}" class="{{ $pill }}">Report damage</a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </x-tab-panel>

                {{-- Dates that are already taken, so borrowers can pick free ones. --}}
                <x-tab-panel title="Booked dates" color="teal" band="neutral">
                    @forelse ($bookedRequests as $booking)
                        <div class="mt-2 flex items-center justify-between rounded-lg bg-neutral-900 px-4 py-2 font-mono text-xs first:mt-0">
                            <span class="text-neutral-100">
                                {{ $booking->start_date->format('d M Y') }} &ndash; {{ $booking->end_date->format('d M Y') }}
                            </span>
                            <span class="text-neutral-400">{{ $booking->borrowerOrganization->name }}</span>
                        </div>
                    @empty
                        <p class="font-mono text-xs text-neutral-400">No upcoming bookings. All dates are free.</p>
                    @endforelse
                </x-tab-panel>
            </div>

            {{-- RIGHT: borrow request form --}}
            <div>
                <x-tab-panel title="Request to borrow" color="blue" band="neutral">
                    {{-- Errors that are not tied to one field (e.g. item damaged) come back under the key "item". --}}
                    @error('item')
                        <div class="mb-4 rounded-lg bg-red-600 p-3 font-mono text-xs text-white">{{ $message }}</div>
                    @enderror

                    @if (! $item->isBookable())
                        <p class="font-mono text-xs text-neutral-400">This item is {{ strtolower($item->status->label()) }} and cannot be borrowed right now.</p>
                    @elseif ($userOrganizations->isEmpty())
                        <p class="font-mono text-xs text-neutral-400">You need to belong to an organization to borrow items.</p>
                    @else
                        <form method="POST" action="{{ route('borrow-requests.store', $item) }}" class="space-y-4">
                            @csrf

                            <div>
                                <x-input-label for="borrower_organization_id" value="Borrowing as" />
                                <select id="borrower_organization_id" name="borrower_organization_id" required class="{{ $input }}">
                                    @foreach ($userOrganizations as $organization)
                                        <option value="{{ $organization->id }}" @selected((int) old('borrower_organization_id') === $organization->id)>{{ $organization->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('borrower_organization_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="start_date" value="Start date" />
                                <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" min="{{ today()->toDateString() }}" :value="old('start_date')" required />
                                <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="end_date" value="End date" />
                                <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" min="{{ today()->toDateString() }}" :value="old('end_date')" required />
                                <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="purpose" value="Purpose" />
                                <textarea id="purpose" name="purpose" rows="3" required class="{{ $input }}">{{ old('purpose') }}</textarea>
                                <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
                            </div>

                            <x-primary-button class="w-full justify-center">Send request</x-primary-button>
                        </form>
                    @endif
                </x-tab-panel>
            </div>
        </div>
    </div>

    {{-- Delete confirmation modal (Breeze's x-modal, opened by the Delete button above). --}}
    @can('delete', $item)
        <x-modal name="confirm-item-deletion" focusable>
            <form method="POST" action="{{ route('items.destroy', $item) }}" class="p-6">
                @csrf
                @method('DELETE')

                <h2 class="font-serif text-2xl text-gray-900 dark:text-white">Delete "{{ $item->name }}"?</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">This removes the item and its photo. It cannot be undone.</p>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <x-danger-button>Yes, delete</x-danger-button>
                </div>
            </form>
        </x-modal>
    @endcan
</x-app-layout>
