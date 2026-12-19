{{-- $isOrgAdmin and $navOrganizations are provided by a view composer in AppServiceProvider (no database logic in this view). --}}
<nav x-data="{ open: false }" class="sticky top-0 z-30 bg-white dark:bg-neutral-900 border-b border-gray-100 dark:border-neutral-800">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <span class="font-serif text-3xl font-semibold tracking-tight text-gray-900 dark:text-white">{{ config('app.name', 'Valto') }}</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 lg:-my-px lg:ms-10 lg:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('items.index')" :active="request()->routeIs('items.*')">
                        {{ __('Items') }}
                    </x-nav-link>
                    <x-nav-link :href="route('borrow-requests.my')" :active="request()->routeIs('borrow-requests.my')">
                        {{ __('My Requests') }}
                    </x-nav-link>
                    @if ($isOrgAdmin)
                        <x-nav-link :href="route('borrow-requests.incoming')" :active="request()->routeIs('borrow-requests.incoming')">
                            {{ __('Incoming Requests') }}
                        </x-nav-link>
                    @endif
                    <x-nav-link :href="route('damage-reports.index')" :active="request()->routeIs('damage-reports.*')">
                        {{ __('Damage Reports') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden lg:flex lg:items-center lg:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-neutral-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        @if ($navOrganizations->isNotEmpty())
                            <div class="px-4 py-2 border-b border-gray-200 dark:border-neutral-600">
                                <div class="font-mono text-xs uppercase tracking-wider text-gray-400 dark:text-neutral-400">Organization</div>
                                <div class="mt-1 space-y-1">
                                    @foreach ($navOrganizations as $org)
                                        <div class="flex items-center justify-between gap-2 text-xs text-gray-700 dark:text-gray-200">
                                            <span class="truncate font-medium">{{ $org->name }}</span>
                                            <span class="shrink-0 font-mono uppercase text-gray-500 dark:text-neutral-400">{{ ucfirst($org->pivot->role) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-neutral-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-neutral-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('items.index')" :active="request()->routeIs('items.*')">
                {{ __('Items') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('borrow-requests.my')" :active="request()->routeIs('borrow-requests.my')">
                {{ __('My Requests') }}
            </x-responsive-nav-link>
            @if ($isOrgAdmin)
                <x-responsive-nav-link :href="route('borrow-requests.incoming')" :active="request()->routeIs('borrow-requests.incoming')">
                    {{ __('Incoming Requests') }}
                </x-responsive-nav-link>
            @endif
            <x-responsive-nav-link :href="route('damage-reports.index')" :active="request()->routeIs('damage-reports.*')">
                {{ __('Damage Reports') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-neutral-600">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                @if ($navOrganizations->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($navOrganizations as $org)
                            <span class="rounded-full bg-gray-100 dark:bg-neutral-800 px-2.5 py-0.5 font-mono text-xs text-gray-600 dark:text-neutral-300">
                                {{ $org->name }} &middot; {{ ucfirst($org->pivot->role) }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
