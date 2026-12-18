<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
                {{ __('Campus Items') }}
            </h2>

            {{-- Only org admins pass ItemPolicy::create, so only they see this button. --}}
            @can('create', App\Models\Item::class)
                <a href="{{ route('items.create') }}"
                   class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-500">
                    + Add Item
                </a>
            @endcan
        </div>
    </x-slot>

    @php
        // Shared look for the dark filter fields.
        $field = 'rounded-md border-neutral-700 bg-neutral-800 text-sm text-neutral-100 placeholder-neutral-500 shadow-sm focus:border-white focus:ring-white';
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Stacked folder tabs, styled after the design reference, sitting directly on the dark page. --}}
            <div class="py-4 text-neutral-100">

                <p class="text-sm text-neutral-500">Campus / Catalog</p>
                <h1 class="mt-2 font-serif text-4xl sm:text-5xl">
                    @if ($items->total() > 0)
                        Items {{ $items->firstItem() }}&ndash;{{ $items->lastItem() }}
                        <span class="text-neutral-500">of {{ $items->total() }}</span>
                    @else
                        Items
                    @endif
                </h1>

                {{-- Search + filters. A GET form, so filters live in the URL and survive pagination. --}}
                <form method="GET" action="{{ route('items.index') }}" class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, description, location..."
                           class="{{ $field }} lg:col-span-2">

                    <select name="category" class="{{ $field }}">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="{{ $field }}">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>

                    <select name="organization_id" class="{{ $field }}">
                        <option value="">All organizations</option>
                        @foreach ($organizations as $organization)
                            <option value="{{ $organization->id }}" @selected((int) request('organization_id') === $organization->id)>{{ $organization->name }}</option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-3 sm:col-span-2 lg:col-span-5">
                        <button class="rounded-md bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-900 transition hover:bg-neutral-200">Apply filters</button>
                        <a href="{{ route('items.index') }}" class="text-xs font-semibold uppercase tracking-widest text-neutral-400 hover:text-white">Reset</a>
                    </div>
                </form>

                {{-- The stack of tabs, or an empty state when nothing matches. --}}
                @if ($items->isEmpty())
                    <div class="mt-12 rounded-lg border border-neutral-700 p-12 text-center text-neutral-400">
                        <p class="font-serif text-2xl text-neutral-200">No items found.</p>
                        <p class="mt-1 text-sm">Try a different search or reset the filters.</p>
                    </div>
                @else
                    <div class="mt-10 flex flex-wrap items-center justify-between gap-2 font-mono text-xs text-neutral-400">
                        <span>Tabs are color-coded by category &middot; click any tab to expand</span>
                        <span class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Available</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-blue-400"></span>Borrowed</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-yellow-400"></span>Maintenance</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-red-500"></span>Damaged</span>
                        </span>
                    </div>

                    <div class="mt-4">
                        @foreach ($items as $item)
                            <x-item-tab :item="$item" :index="$loop->index" />
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $items->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
