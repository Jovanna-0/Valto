{{--
    Fields shared by items/create and items/edit, so the form is written once.
    Create passes $organizations (and no $item); edit passes $item and $statuses.
    old('field', default) re-fills the form after a validation error, falling back to the saved value.
--}}
@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-gray-300';
@endphp

{{-- Organization: chosen once when creating, fixed afterwards. --}}
@isset($organizations)
    <div>
        <x-input-label for="organization_id" value="Organization" />
        <select id="organization_id" name="organization_id" required class="{{ $input }}">
            @foreach ($organizations as $organization)
                <option value="{{ $organization->id }}" @selected((int) old('organization_id') === $organization->id)>{{ $organization->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('organization_id')" class="mt-2" />
    </div>
@endisset

<div>
    <x-input-label for="name" value="Item name" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $item->name ?? '')" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="grid gap-6 sm:grid-cols-2">
    <div>
        <x-input-label for="category" value="Category" />
        <x-text-input id="category" name="category" type="text" class="mt-1 block w-full" placeholder="e.g. Audio, Camera, Furniture" :value="old('category', $item->category ?? '')" required />
        <x-input-error :messages="$errors->get('category')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="location" value="Storage location" />
        <x-text-input id="location" name="location" type="text" class="mt-1 block w-full" :value="old('location', $item->location ?? '')" />
        <x-input-error :messages="$errors->get('location')" class="mt-2" />
    </div>
</div>

{{-- Status can only be changed on the edit form. --}}
@isset($statuses)
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="{{ $input }}">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $item->status->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>
@endisset

<div>
    <x-input-label for="description" value="Description" />
    <textarea id="description" name="description" rows="3" class="{{ $input }}">{{ old('description', $item->description ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div>
    <x-input-label for="condition_notes" value="Condition notes" />
    <textarea id="condition_notes" name="condition_notes" rows="2" class="{{ $input }}">{{ old('condition_notes', $item->condition_notes ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('condition_notes')" class="mt-2" />
</div>

<div>
    <x-input-label for="photo" value="Photo (JPG, PNG or WEBP, max 3 MB)" />

    {{-- On edit, show the current photo so the admin knows what will be replaced. --}}
    @if (isset($item) && $item->photoUrl())
        <img src="{{ $item->photoUrl() }}" alt="Current photo" class="mt-2 h-32 w-32 rounded-lg object-cover">
    @endif

    <input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp"
           class="mt-2 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-400">
    <x-input-error :messages="$errors->get('photo')" class="mt-2" />
</div>
