<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
            {{ __('Add Item') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-tab-panel title="Add item" color="blue" band="neutral">
                {{-- enctype is required, otherwise the photo file is not sent to the server. --}}
                <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    @include('items._form')

                    <div class="flex items-center gap-3">
                        <x-primary-button>Save item</x-primary-button>
                        <a href="{{ route('items.index') }}" class="text-sm text-neutral-400 hover:text-white">Cancel</a>
                    </div>
                </form>
            </x-tab-panel>
        </div>
    </div>
</x-app-layout>
