<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Valto') }} - Org resources, shared smarter</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|cormorant-garamond:500,600,700|ibm-plex-mono:400,500&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-neutral-900 text-neutral-100">

        {{-- Top bar: shows Dashboard if logged in, otherwise Log in / Register. --}}
        <header class="max-w-6xl mx-auto flex items-center justify-between px-6 py-6">
            <a href="/" class="font-serif text-3xl font-semibold tracking-tight text-white">{{ config('app.name', 'Valto') }}</a>

            <nav class="flex items-center gap-3 font-mono text-xs uppercase tracking-wider">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-md bg-white px-4 py-2 font-semibold text-neutral-900 transition hover:bg-neutral-200">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 text-neutral-300 transition hover:text-white">Log in</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-md bg-white px-4 py-2 font-semibold text-neutral-900 transition hover:bg-neutral-200">Register</a>
                    @endif
                @endauth
            </nav>
        </header>

        <main class="max-w-6xl mx-auto px-6">
            {{-- Hero --}}
            <section class="py-16 sm:py-24">
                <p class="text-sm text-neutral-500">Student organizations / Shared catalog</p>
                <h1 class="mt-3 max-w-4xl font-serif text-5xl font-semibold leading-tight sm:text-7xl">
                    Borrow campus equipment, <span class="text-neutral-500">without the chaos.</span>
                </h1>
                <p class="mt-6 max-w-2xl font-mono text-sm leading-relaxed text-neutral-400">
                    List reusable equipment in one shared catalog, request what you need, and keep track of every loan from request to return.
                </p>

                <div class="mt-10 flex flex-wrap gap-4 font-mono text-xs uppercase tracking-wider">
                    @auth
                        <a href="{{ route('items.index') }}" class="rounded-md bg-white px-6 py-3 font-semibold text-neutral-900 transition hover:bg-neutral-200">Browse items</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md bg-white px-6 py-3 font-semibold text-neutral-900 transition hover:bg-neutral-200">Log in</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-md border border-neutral-600 px-6 py-3 font-semibold text-white transition hover:border-white">Create account</a>
                        @endif
                    @endauth
                </div>
            </section>

            {{-- Feature tabs: a stack of colored folder tabs, like the design reference --}}
            <section class="pb-24">
                @php
                    $features = [
                        ['title' => 'One shared catalog', 'color' => 'rose', 'text' => 'Every organization lists its equipment in one place, with photos and condition notes.'],
                        ['title' => 'No double-booking', 'color' => 'orange', 'text' => 'Dates are checked automatically, so two groups can never book the same item at once.'],
                        ['title' => 'Full loan tracking', 'color' => 'teal', 'text' => 'Follow each request from pending to approved, borrowed and returned, with overdue alerts.'],
                        ['title' => 'Damage reports', 'color' => 'indigo', 'text' => 'Report problems with photo evidence so items get fixed before the next borrower.'],
                    ];
                @endphp

                @foreach ($features as $feature)
                    <x-tab-panel :title="$feature['title']" :color="$feature['color']" :stacked="! $loop->first" :in-stack="true" :offset="($loop->index % 4) * 18">
                        <p class="max-w-xl font-mono text-xs leading-relaxed">{{ $feature['text'] }}</p>
                    </x-tab-panel>
                @endforeach
            </section>
        </main>

        <footer class="pb-8 text-center font-mono text-xs uppercase tracking-wider text-neutral-600">
            &copy; {{ date('Y') }} {{ config('app.name', 'Valto') }}
        </footer>
    </body>
</html>
