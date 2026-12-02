{{--
    layouts/footer.blade.php
    Institutional footer: system identity, office, and data freshness.
    Presentation only.
--}}

@php
    $refreshedAt = now();
@endphp

<footer class="no-print shrink-0 border-t border-gray-200 bg-white">
    <div class="content-max flex flex-col gap-3 px-4 py-3.5 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">

        {{-- Identity --}}
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-da-50 ring-1 ring-inset ring-da-100"
                aria-hidden="true">
                <svg class="h-4 w-4 text-da-600" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.008v.008H6.75V6.75zm0 3h.008v.008H6.75V9.75z"/>
                </svg>
            </span>

            <div class="min-w-0">
                <p class="truncate text-xs font-semibold text-gray-800">
                    Rice Program MIS <span class="font-mono text-[0.6875rem] font-medium text-gray-500">v1.0.0</span>
                </p>
                <p class="truncate text-[0.6875rem] text-gray-500">
                    Department of Agriculture &middot; Municipality of Carmen, Bohol
                </p>
            </div>
        </div>

        {{-- Data freshness --}}
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[0.6875rem] text-gray-500 md:justify-end">

            <p class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
                <span class="font-semibold uppercase tracking-[0.1em] text-gray-400">Last Data Refresh</span>
                <time datetime="{{ $refreshedAt->toIso8601String() }}" class="font-semibold tabular text-gray-600">
                    {{ $refreshedAt->format('d M Y, h:i A') }}
                </time>
            </p>

            <span class="hidden h-3 w-px bg-gray-200 sm:block" aria-hidden="true"></span>

            <p class="tabular">
                &copy; {{ date('Y') }} DA Regional Office VII &middot; Carmen, Bohol
            </p>
        </div>

    </div>
</footer>
