{{--
    layouts/topbar.blade.php
    Executive header: identity + system status + balanced global search +
    notifications + user menu. Presentation layer only — all routes, the AJAX
    search endpoint and the profile dropdown behaviour are unchanged.
--}}

@php
    // Provided (and cache-backed) by the AppServiceProvider view composer —
    // avoids a COUNT query on every page load.
    $unreadCount = $unreadNotifications ?? 0;
    $lastUpdated = now();
@endphp

<header class="no-print sticky top-0 z-30 border-b border-gray-200 bg-white shadow-header">

    {{-- Institutional accent rail --}}
    <div class="h-[3px] w-full bg-gradient-to-r from-da-800 via-da-600 to-teal-600" aria-hidden="true"></div>

    <div class="flex flex-wrap items-center gap-x-3 gap-y-3 px-3 py-3 sm:px-5 lg:px-7">

        {{-- ── LEFT: navigation toggle + page identity ──────────────── --}}
        <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">

            <button
                id="sidebar-toggle"
                type="button"
                x-data
                @click.stop="$dispatch('toggle-sidebar')"
                class="md:hidden flex h-10 w-10 min-h-[40px] min-w-[40px] shrink-0 cursor-pointer items-center justify-center
                       rounded-lg border border-gray-200 text-da-700 transition hover:bg-da-50
                       focus:outline-none focus:ring-2 focus:ring-da-600/30 active:scale-95"
                aria-label="Open Navigation Drawer"
                aria-controls="sidebar">

                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="2" stroke="currentColor" class="pointer-events-none h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>

            <div class="min-w-0">
                <h1 class="truncate text-base font-bold leading-tight tracking-tight text-gray-900 sm:text-lg lg:text-xl">
                    @yield('header', 'Dashboard')
                </h1>

                <p class="mt-0.5 hidden truncate text-2xs font-medium uppercase tracking-[0.1em] text-gray-500 sm:block">
                    Rice Program Monitoring Information System
                </p>
            </div>
        </div>

        {{-- ── CENTER: global AJAX search + date filter (balanced, low emphasis) ───── --}}
        <div class="order-last w-full md:order-none md:w-auto md:flex-1 md:max-w-[40rem] lg:max-w-[46rem] flex items-center gap-2"
            x-data='{
                url: $el.dataset.searchUrl,
                query: {{ json_encode(is_string(request('q')) ? request('q') : '') }},
                open: false,
                loading: false,
                results: [],
                timer: null,
                debouncedSearch() {
                    clearTimeout(this.timer);
                    if (this.query.trim().length < 2) {
                        this.results = [];
                        this.open = false;
                        return;
                    }
                    this.timer = setTimeout(() => this.search(), 300);
                },
                async search() {
                    this.loading = true;
                    try {
                        const response = await fetch(this.url + "?q=" + encodeURIComponent(this.query.trim()), {
                            headers: {
                                "X-Requested-With": "XMLHttpRequest",
                                "Accept": "application/json"
                            }
                        });
                        const data = await response.json();
                        this.results = data.results || [];
                        this.open = this.results.length > 0 || this.query.trim().length >= 2;
                    } catch (error) {
                        this.results = [];
                    }
                    this.loading = false;
                }
            }'
            @click.outside="open = false"
            data-search-url="{{ route('dashboard.search') }}">

            <div class="relative flex-1 min-w-0">

                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor"
                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 10.6 10.6Z"/>
                </svg>

                <input type="search"
                    id="top_search_input"
                    x-model="query"
                    @input="debouncedSearch"
                    @focus="open = query.trim().length >= 2"
                    @keydown.escape="open = false"
                    @keydown.enter.prevent="$dispatch('run-dashboard-filters')"
                    autocomplete="off"
                    aria-label="Search farmers by name, RSBSA number, or barangay"
                    placeholder="Search farmer, RSBSA no., barangay"
                    class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50/80 py-1.5 pl-9 pr-3
                           text-xs text-gray-800 placeholder:text-gray-400 transition
                           hover:border-gray-300 hover:bg-white
                           focus:border-da-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-da-600/20">

                {{-- Results dropdown --}}
                <div x-show="open" x-cloak style="display: none;"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="transform opacity-0 scale-95"
                    x-transition:enter-end="transform opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="transform opacity-100 scale-100"
                    x-transition:leave-end="transform opacity-0 scale-95"
                    class="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">

                    <div x-show="loading" class="px-4 py-3 text-xs text-gray-400">Searching...</div>

                    <template x-if="!loading && results.length === 0">
                        <div class="px-4 py-3 text-xs text-gray-400">
                            No farmers found for "<span x-text="query"></span>"
                        </div>
                    </template>

                    <template x-if="!loading && results.length > 0">
                        <ul role="listbox">
                            <template x-for="result in results" :key="result.id">
                                <li>
                                    <a :href="result.url" @click="open = false"
                                        class="flex cursor-pointer items-center gap-3 border-b border-gray-50 px-4 py-2.5 transition last:border-b-0 hover:bg-da-50">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-da-100 text-da-700 ring-1 ring-inset ring-da-200">
                                            <span class="text-xs font-bold" x-text="result.name ? result.name.substring(0, 2).toUpperCase() : 'F'"></span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-semibold text-gray-800" x-text="result.name"></p>
                                            <p class="truncate text-[0.6875rem] text-gray-500">
                                                <span x-text="result.rsbsa_number || ''"></span>
                                                <template x-if="result.barangay">
                                                    <span> · <span x-text="result.barangay"></span></span>
                                                </template>
                                            </p>
                                        </div>
                                    </a>
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>
            </div>

        {{-- ── RIGHT: status meta + actions ─────────────────────────── --}}
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">



            {{-- Notifications --}}
            <a href="{{ route('notifications.index') }}"
                class="relative grid h-10 w-10 place-items-center rounded-lg border border-gray-200 bg-white
                       text-gray-600 transition hover:border-da-200 hover:bg-da-50 hover:text-da-700
                       focus:outline-none focus:ring-2 focus:ring-da-600/30 active:scale-95"
                aria-label="Notifications{{ $unreadCount ? ' (' . $unreadCount . ' unread)' : '' }}">

                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.7" stroke="currentColor" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 1 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                </svg>

                @if ($unreadCount)
                    <span class="absolute -right-1.5 -top-1.5 grid h-[1.25rem] min-w-[1.25rem] place-items-center
                                 rounded-full bg-red-600 px-1 text-[0.625rem] font-bold leading-none text-white
                                 ring-2 ring-white shadow-sm">
                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        <span class="sr-only"> unread notifications</span>
                    </span>
                @endif
            </a>

            {{-- Dashboard date filter (when on dashboard) --}}
            @if(Route::currentRouteName() === 'dashboard')
            <div class="hidden md:flex items-center gap-2" x-data="{
                appliedFrom: {{ json_encode(is_string(request('date_from')) ? request('date_from') : '') }},
                appliedTo: {{ json_encode(is_string(request('date_to')) ? request('date_to') : '') }},
                from: {{ json_encode(is_string(request('date_from')) ? request('date_from') : '') }},
                to: {{ json_encode(is_string(request('date_to')) ? request('date_to') : '') }},
                open: false,
                filtering: false,
                fmt(v) {
                    if (!v) return null;
                    const d = new Date(v + 'T00:00:00');
                    return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
                },
                label() {
                    if (this.from && this.to) return this.fmt(this.from) + ' – ' + this.fmt(this.to);
                    if (this.from) return 'From ' + this.fmt(this.from);
                    if (this.to) return 'Until ' + this.fmt(this.to);
                    return 'All Dates';
                },
                close() {
                    this.from = this.appliedFrom;
                    this.to = this.appliedTo;
                    this.open = false;
                },
                applyFilters() {
                    if (this.filtering) return;
                    const form = this.$root.querySelector('form');
                    if (!form) return;

                    const search = document.getElementById('top_search_input');
                    const qInput = form.querySelector('input[name=q]');
                    if (qInput) qInput.value = search ? (search.value || '').trim() : '';

                    this.appliedFrom = this.from;
                    this.appliedTo = this.to;
                    this.filtering = true;
                    this.open = false;

                    window.dispatchEvent(new CustomEvent('dashboard-filter-loading'));
                    form.submit();
                }
            }" @click.outside="close()"
               @run-dashboard-filters.window="applyFilters()"
               @pageshow.window="filtering = false">
                @php
                    $today = now()->toDateString();
                    $dateLast7 = now()->subDays(7)->toDateString();
                    $dateLast30 = now()->subDays(30)->toDateString();
                    $monthStart = now()->startOfMonth()->toDateString();
                    $yearStart = now()->startOfYear()->toDateString();
                @endphp
                <form method="GET" action="{{ route('dashboard') }}" class="relative">
                    <button type="button" @click="open ? close() : (open = true)" :aria-expanded="open.toString()" aria-haspopup="dialog"
                        class="h-9 min-w-[140px] rounded-lg border border-gray-200 bg-gray-50/80 px-3 py-1.5 flex items-center justify-between gap-2 text-left transition hover:border-gray-300 hover:bg-white focus:border-da-600 focus:outline-none focus:ring-2 focus:ring-da-600/20">
                        <span class="flex min-w-0 items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-da-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                            </svg>
                            <span class="truncate text-xs font-medium" x-text="label()"></span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>
                    <div x-show="open" x-cloak style="display: none;"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        role="dialog" aria-label="Select date range"
                        class="absolute right-0 top-full z-50 mt-2 w-full min-w-[16rem] max-w-[calc(100vw-3rem)] rounded-xl border border-gray-200 bg-white p-3 shadow-lg">
                        <p class="form-label">Quick range</p>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach ([
                                'All Time' => ['', ''],
                                'Last 7 Days' => [$dateLast7, $today],
                                'Last 30 Days' => [$dateLast30, $today],
                                'This Month' => [$monthStart, $today],
                                'This Year' => [$yearStart, $today],
                            ] as $presetLabel => [$presetFrom, $presetTo])
                                <button type="button" @click="from='{{ $presetFrom }}'; to='{{ $presetTo }}';"
                                    class="w-full rounded-md border px-2.5 py-1.5 text-xs font-medium transition"
                                    :class="(from === '{{ $presetFrom }}' && to === '{{ $presetTo }}') ? 'border-da-600 bg-da-600 text-white' : 'border-gray-200 text-gray-600 hover:border-da-300 hover:bg-da-50 hover:text-da-700'">{{ $presetLabel }}</button>
                            @endforeach
                        </div>
                        <div class="my-3 border-t border-gray-100"></div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div>
                                <label for="top_date_from" class="form-label">From</label>
                                <input type="date" id="top_date_from" name="date_from" x-model="from" max="{{ $today }}"
                                    class="form-control h-9 text-xs">
                            </div>
                            <div>
                                <label for="top_date_to" class="form-label">To</label>
                                <input type="date" id="top_date_to" name="date_to" x-model="to" max="{{ $today }}"
                                    class="form-control h-9 text-xs">
                            </div>
                        </div>
                        <div class="mt-3 border-t border-gray-100 pt-3">
                            <button type="button" @click="applyFilters()" :disabled="filtering"
                                :aria-busy="filtering.toString()"
                                class="btn btn-primary h-9 w-full text-xs">
                                <svg x-show="filtering" x-cloak style="display: none;"
                                    class="h-3.5 w-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span x-text="filtering ? 'Applying…' : 'Apply'">Apply</span>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}">
                    @if(request('season'))<input type="hidden" name="season" value="{{ request('season') }}">@endif
                </form>
            </div>
            <div class="hidden h-7 w-px bg-gray-200 sm:block" aria-hidden="true"></div>
            @endif

            <div class="hidden h-7 w-px bg-gray-200 sm:block" aria-hidden="true"></div>

            {{-- ── USER PROFILE ────────────────────────────────────── --}}
            <div class="relative"
                x-data="{ profileOpen: false }"
                @click.outside="profileOpen = false"
                @keydown.escape.window="profileOpen = false"
                @open-delete-modal.window="profileOpen = false">

                <button type="button" @click.stop="profileOpen = !profileOpen"
                    class="flex cursor-pointer items-center gap-2 rounded-lg border border-transparent p-1 transition
                           hover:border-gray-200 hover:bg-gray-50 active:scale-95
                           focus:outline-none focus:ring-2 focus:ring-da-600/30 sm:pr-2.5"
                    aria-haspopup="true"
                    :aria-expanded="profileOpen.toString()">

                    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-da-100 text-sm font-bold text-da-700 ring-1 ring-inset ring-da-200">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="hidden min-w-0 text-left md:block">
                        <p class="max-w-[10rem] truncate text-xs font-semibold text-gray-800">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="truncate text-[0.6875rem] font-medium text-gray-500">
                            {{ auth()->user()->isAdmin() ? 'Administrator' : 'Staff' }}
                        </p>
                    </div>

                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="2" stroke="currentColor"
                        class="hidden h-3.5 w-3.5 text-gray-400 transition-transform duration-200 sm:block"
                        :class="{ 'rotate-180': profileOpen }">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                    </svg>
                </button>

                {{-- Dropdown menu --}}
                <div x-show="profileOpen" x-cloak style="display: none;"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="transform opacity-0 scale-95"
                    x-transition:enter-end="transform opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="transform opacity-100 scale-100"
                    x-transition:leave-end="transform opacity-0 scale-95"
                    class="absolute right-0 z-40 mt-2 w-64 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">

                    <div class="bg-da-700 px-4 py-3.5 text-white">
                        <div class="flex items-center gap-3">
                            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/15 text-sm font-bold ring-1 ring-inset ring-white/30">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-xs font-semibold sm:text-sm">{{ auth()->user()->name }}</h3>
                                <p class="truncate text-[0.6875rem] text-da-100">{{ auth()->user()->email }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="py-1.5">

                        <a href="{{ route('profile.edit') }}" @click="profileOpen = false"
                            class="flex cursor-pointer items-center gap-3 px-4 py-2.5 text-xs text-gray-700 transition hover:bg-da-50 hover:text-da-700 sm:text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.8" stroke="currentColor" class="h-4 w-4 text-gray-400">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 6.75a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Zm-13.5 13.5a7.5 7.5 0 0 1 15 0"/>
                            </svg>
                            My Profile
                        </a>

                        <hr class="my-1 border-gray-100">

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit" @click="profileOpen = false"
                                class="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-xs text-red-600 transition hover:bg-red-50 sm:text-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor" class="h-4 w-4 text-red-500">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                                </svg>
                                Sign Out
                            </button>
                        </form>

                    </div>
                </div>
            </div>

        </div>

    </div>

</header>

{{-- Dashboard filter loading state — shown while the Apply/Enter filter
     request is in flight. Lives outside <header> so its fixed layer is not
     confined by the header's stacking context. --}}
<div id="dashboard-filter-loading" x-data="{ on: false }"
    @dashboard-filter-loading.window="on = true"
    @pageshow.window="on = false"
    x-show="on" x-cloak style="display: none;"
    role="status" aria-live="polite"
    class="fixed inset-0 z-[9000] flex items-center justify-center bg-gray-900/25 backdrop-blur-[1px]">
    <div class="flex items-center gap-2.5 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-lg">
        <svg class="h-4 w-4 animate-spin text-da-600" xmlns="http://www.w3.org/2000/svg" fill="none"
            viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <span class="text-xs font-semibold text-gray-700">Applying filters…</span>
    </div>
</div>
