<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl font-semibold text-gray-900 dark:text-white leading-tight">
            {{ __('Edit Item') }}: {{ $item->name }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-tab-panel title="Edit item" color="orange" band="neutral">
                <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    {{-- HTML forms only support GET/POST, so this hidden field makes Laravel treat it as PUT. --}}
                    @method('PUT')

                    @include('items._form')

                    <div class="flex items-center gap-3">
                        <x-primary-button>Save changes</x-primary-button>
                        <a href="{{ route('items.show', $item) }}" class="text-sm text-neutral-400 hover:text-white">Cancel</a>
                    </div>
                </form>
            </x-tab-panel>
        </div>
    </div>
</x-app-layout>
