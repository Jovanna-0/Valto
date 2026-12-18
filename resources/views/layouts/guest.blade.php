<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Valto') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|cormorant-garamond:500,600,700|ibm-plex-mono:400,500&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        {{-- Shared by login, register, forgot password, etc. --}}
        <div class="min-h-screen flex flex-col items-center justify-center bg-neutral-900 px-4 py-10">
            <a href="/" class="text-center">
                <span class="block font-serif text-6xl font-semibold tracking-tight text-white">{{ config('app.name', 'Valto') }}</span>
                <span class="mt-1 block font-mono text-xs uppercase tracking-wider text-neutral-500">Org resources, shared smarter</span>
            </a>

            <div class="mt-10 w-full sm:max-w-md">
                <x-tab-panel :title="config('app.name', 'Valto')" color="blue">
                    {{-- The band is blue like the tab, so labels and links are forced to white to stay readable. --}}
                    <div class="[&_a]:!text-white [&_label]:!text-white [&_span]:!text-white [&_ul]:!text-yellow-200 [&_.text-green-400]:!text-white">
                        {{ $slot }}
                    </div>
                </x-tab-panel>
            </div>
        </div>
    </body>
</html>
