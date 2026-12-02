{{--
    layouts/sidebar.blade.php
    Executive navigation rail. Presentation layer only: every route link, the
    active-section detection, the admin gate and the logout POST are unchanged.
--}}

<div
    x-data="{
        sidebarOpen: window.innerWidth >= 768,
        touchStartX: 0,
        touchEndX: 0
    }"

    @toggle-sidebar.window="sidebarOpen = !sidebarOpen"
    @close-sidebar.window="sidebarOpen = false"
    @keydown.escape.window="sidebarOpen = false"

    @touchstart="touchStartX = $event.changedTouches[0].screenX"
    @touchend.stop="
        touchEndX = $event.changedTouches[0].screenX;
        if (touchStartX - touchEndX > 50) {
            sidebarOpen = false;
        }
    "

    class="relative no-print"
>

    <!-- Mobile Overlay -->
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.stop="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-gray-900/60 backdrop-blur-sm md:hidden pointer-events-auto"
        style="display:none;">
    </div>

    <!-- Sidebar -->
    <aside
        id="sidebar"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
        class="fixed md:relative top-0 left-0
           z-50 h-full
           w-[82vw] max-w-[288px] md:w-[17rem]
           bg-white
           text-gray-600
           border-r border-gray-200
           shadow-panel md:shadow-none
           flex flex-col
           transform transition-transform duration-300 ease-in-out
           md:translate-x-0
           flex-shrink-0 pointer-events-auto">

        {{-- ── Brand / identity ──────────────────────────────────────── --}}
        <div class="shrink-0 border-b border-gray-200 bg-white px-4 py-4">

            {{-- Mobile drawer handle --}}
            <div class="mb-3 flex items-center justify-between md:hidden">
                <span class="text-2xs font-bold uppercase tracking-[0.14em] text-gray-400">
                    Navigation
                </span>

                <button @click.stop="$dispatch('close-sidebar')" type="button"
                    class="grid h-8 w-8 place-items-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Close Sidebar">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <a href="{{ route('dashboard') }}" @click.stop
                class="group flex items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-da-600/40">

                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-da-50 ring-1 ring-inset ring-da-100 transition group-hover:bg-white group-hover:ring-da-200">
                    <img src="{{ asset('images/da-logo.png') }}" alt="Department of Agriculture logo"
                        class="h-9 w-9 object-contain">
                </span>

                <span class="min-w-0">
                    <span class="block truncate text-[0.625rem] font-semibold uppercase tracking-[0.12em] text-gray-400">
                        Republic of the Philippines
                    </span>
                    <span class="mt-0.5 block truncate text-sm font-bold leading-tight tracking-tight text-da-700">
                        Rice Program MIS
                    </span>
                    <span class="mt-0.5 block truncate text-[0.6875rem] font-medium text-gray-500">
                        Carmen, Bohol
                    </span>
                </span>
            </a>
        </div>

        {{-- ── Navigation ───────────────────────────────────────────── --}}
        <div class="app-scroll app-scroll--primary min-h-0 flex-1 overflow-y-auto px-3 pb-4">

            <nav aria-label="Primary">

                <p class="nav-section">Main Menu</p>

                <ul class="space-y-0.5" role="list">

                    {{-- Dashboard --}}
                    <li>
                        <a href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h14V10"/>
                            </svg>
                            <span class="truncate">Dashboard</span>
                        </a>
                    </li>

                    {{-- Farmer Records --}}
                    <li>
                        <a href="{{ route('farmers.index') }}" aria-current="{{ request()->routeIs('farmers.*') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('farmers.*') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            </svg>
                            <span class="truncate">Farmer Records</span>
                        </a>
                    </li>

                    {{-- Interventions --}}
                    <li>
                        <a href="{{ route('interventions.index') }}" aria-current="{{ request()->routeIs('interventions.*') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('interventions.*') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L3 7l9 5 9-5-9-5zm0 20V12"/>
                            </svg>
                            <span class="truncate">Interventions</span>
                        </a>
                    </li>

                    {{-- Farmer Complaints --}}
                    <li>
                        <a href="{{ route('complaints.index') }}" aria-current="{{ request()->routeIs('complaints.*') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('complaints.*') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 21l1.8-4.4A7.94 7.94 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                            <span class="truncate">Farmer Complaints</span>
                        </a>
                    </li>

                    {{-- Master Lists --}}
                    <li>
                        <a href="{{ route('programs.index') }}" aria-current="{{ request()->routeIs('programs.*') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('programs.*') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M9 5h10M9 12h10M9 19h10M5 5h.01M5 12h.01M5 19h.01"/>
                            </svg>
                            <span class="truncate">Master Lists</span>
                        </a>
                    </li>

                    {{-- Notifications --}}
                    <li>
                        <a href="{{ route('notifications.index') }}" aria-current="{{ request()->routeIs('notifications.*') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('notifications.*') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path d="M13.73 21a2 2 0 01-3.46 0"/>
                            </svg>
                            <span class="truncate">Notifications</span>

                            {{-- Cache-backed count from the AppServiceProvider composer --}}
                            @if (! empty($unreadNotifications))
                                <span class="badge badge-danger ml-auto tabular">
                                    {{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}
                                </span>
                            @endif
                        </a>
                    </li>

                    {{-- Reports --}}
                    <li>
                        <a href="{{ route('reports.index') }}" aria-current="{{ request()->routeIs('reports.*') ? 'page' : 'false' }}"
                            class="nav-link {{ request()->routeIs('reports.*') ? 'nav-link--active' : '' }}">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 19h16"/>
                                <path d="M7 16V8"/>
                                <path d="M12 16V4"/>
                                <path d="M17 16v-6"/>
                            </svg>
                            <span class="truncate">Reports</span>
                        </a>
                    </li>

                </ul>

                @if (auth()->user()->isAdmin())

                    <p class="nav-section">Administration</p>

                    <ul class="space-y-0.5" role="list">

                        {{-- User Accounts --}}
                        <li>
                            <a href="{{ route('accounts.index') }}" aria-current="{{ request()->routeIs('accounts.*') ? 'page' : 'false' }}"
                                class="nav-link {{ request()->routeIs('accounts.*') ? 'nav-link--active' : '' }}">
                                <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M23 21v-2a4 4 0 00-3-3.87"/>
                                </svg>
                                <span class="truncate">User Accounts</span>
                            </a>
                        </li>

                        {{-- Trash --}}
                        <li>
                            <a href="{{ route('trash.index') }}" aria-current="{{ request()->routeIs('trash.*') ? 'page' : 'false' }}"
                                class="nav-link {{ request()->routeIs('trash.*') ? 'nav-link--active' : '' }}">
                                <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                </svg>
                                <span class="truncate">Trash</span>
                            </a>
                        </li>

                        {{-- System Logs --}}
                        <li>
                            <a href="{{ route('system-logs.index') }}" aria-current="{{ request()->routeIs('system-logs.*') ? 'page' : 'false' }}"
                                class="nav-link {{ request()->routeIs('system-logs.*') ? 'nav-link--active' : '' }}">
                                <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/>
                                </svg>
                                <span class="truncate">System Logs</span>
                            </a>
                        </li>

                    </ul>

                @endif

            </nav>
        </div>

        {{-- ── Account + logout (integrated) ─────────────────────────── --}}
        <div class="mt-auto shrink-0 border-t border-gray-200 bg-gray-50/60">

            <div class="px-3 py-3">

                <div class="flex items-center gap-2.5 rounded-lg bg-white px-2.5 py-2 ring-1 ring-inset ring-gray-200">
                    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-da-600 text-xs font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-gray-800">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="truncate text-[0.6875rem] font-medium text-gray-500">
                            {{ ucfirst(auth()->user()->role) }}
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf

                    <button type="submit" @click.stop
                        class="group flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold
                               text-gray-600 transition hover:bg-red-50 hover:text-red-600
                               focus:outline-none focus:ring-2 focus:ring-red-500/30">

                        <svg class="h-4 w-4 shrink-0 text-gray-400 transition-colors group-hover:text-red-500"
                            fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1"/>
                        </svg>

                        <span class="truncate">Log Out</span>
                    </button>
                </form>
            </div>

            <div class="h-[3px] w-full bg-gradient-to-r from-da-700 via-da-600 to-teal-600" aria-hidden="true"></div>
        </div>

    </aside>

</div>
