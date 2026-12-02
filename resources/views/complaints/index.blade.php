@extends('layouts.app')

@section('title', 'Farmer Complaints')
@section('header', 'Farmer Complaints')

@section('content')

{{-- ── KPI ROW — compact horizontal cards ─────────────────────────── --}}
<section class="mb-2 grid grid-cols-2 items-stretch gap-2 md:grid-cols-3 xl:grid-cols-6"
    role="region" aria-label="Complaint Key Performance Indicators">

    <x-ui.kpi-card
        layout="horizontal"
        label="Total Complaints"
        :value="number_format($metrics['total'])"
        tone="primary"
        hint="All recorded complaints"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18m0-13.5h13.5l-1.5 4.5 1.5 4.5H3"/>' />

    <x-ui.kpi-card
        layout="horizontal"
        label="Pending"
        :value="number_format($metrics['pending'])"
        tone="warning"
        hint="Awaiting action"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>' />

    <x-ui.kpi-card
        layout="horizontal"
        label="Under Verification"
        :value="number_format($metrics['under_verification'])"
        tone="secondary"
        hint="Being validated"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>' />

    <x-ui.kpi-card
        layout="horizontal"
        label="Under Investigation"
        :value="number_format($metrics['under_investigation'])"
        tone="primary"
        hint="Case being investigated"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 10.6 10.6Z"/>' />

    <x-ui.kpi-card
        layout="horizontal"
        label="Resolved"
        :value="number_format($metrics['resolved'])"
        tone="secondary"
        hint="Resolution recorded"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>' />

    <x-ui.kpi-card
        layout="horizontal"
        label="Referred"
        :value="number_format($metrics['referred'])"
        tone="neutral"
        hint="Endorsed to another office"
        icon='<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>' />
</section>

{{-- ── COMPACT FILTER TOOLBAR (single row on desktop) ─────────────── --}}
@php $dateActive = filled($dateFrom) || filled($dateTo); @endphp
<form method="GET" action="{{ route('complaints.index') }}" role="search"
      x-data="{ showDates: {{ $dateActive ? 'true' : 'false' }} }"
      class="bg-white rounded-2xl shadow-sm border border-gray-100 px-3 py-2 mb-2">
    <div class="flex flex-wrap items-end gap-1.5 xl:flex-nowrap xl:gap-2">

        {{-- Search --}}
        <div class="w-full min-w-0 sm:flex-1 sm:min-w-[180px] xl:min-w-[160px]">
            <label for="filter_search" class="sr-only">Search complaints</label>
            <input type="text" id="filter_search" name="search" value="{{ $search }}"
                placeholder="Search reference, farmer name, or RSBSA No."
                class="h-9 w-full min-w-0 border border-gray-300 rounded-lg px-2.5 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500" />
        </div>

        {{-- Status --}}
        <div class="w-full min-w-0 sm:w-[calc(50%-0.375rem)] md:w-auto xl:w-[11.5rem] xl:shrink-0">
            <label for="filter_status" class="sr-only">Status</label>
            <select id="filter_status" name="status"
                class="h-9 w-full border border-gray-300 rounded-lg px-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500">
                <option value="">All Statuses</option>
                @foreach(\App\Support\ComplaintStatus::all() as $s)
                    <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
            </select>
        </div>

        {{-- Category --}}
        <div class="w-full min-w-0 sm:w-[calc(50%-0.375rem)] md:w-auto xl:w-[13.5rem] xl:shrink-0">
            <label for="filter_category" class="sr-only">Complaint category</label>
            <select id="filter_category" name="category"
                class="h-9 w-full border border-gray-300 rounded-lg px-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500">
                <option value="">All Complaint Categories</option>
                @foreach(\App\Models\Complaint::CATEGORIES as $c)
                    <option value="{{ $c }}" {{ $category === $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
        </div>

        {{-- Date (collapsible, optional) --}}
        <div class="w-full shrink-0 sm:w-auto">
            <button type="button" @click="showDates = !showDates"
                :aria-expanded="showDates.toString()" aria-controls="complaints-date-range"
                class="relative inline-flex h-9 items-center gap-1.5 rounded-lg border px-2.5 text-sm transition
                       focus:outline-none focus:ring-2 focus:ring-green-500"
                :class="showDates || {{ $dateActive ? 'true' : 'false' }}
                    ? 'border-green-300 bg-green-50 text-green-800'
                    : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 9h18M4.5 6.75h15A1.5 1.5 0 0121 8.25v11.25A1.5 1.5 0 0119.5 21h-15A1.5 1.5 0 013 19.5V8.25A1.5 1.5 0 014.5 6.75z"/>
                </svg>
                <span>Date</span>
                @if($dateActive)
                    <span class="inline-flex items-center rounded-full bg-green-700 px-1.5 py-0.5 text-[0.625rem] font-semibold leading-none text-white">Active</span>
                @endif
                <svg class="h-3.5 w-3.5 shrink-0 text-current opacity-70 transition-transform" :class="showDates ? 'rotate-180' : ''"
                    fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        <div id="complaints-date-range" x-show="showDates"{{ $dateActive ? '' : ' x-cloak' }}
            class="flex w-full min-w-0 gap-1.5 sm:w-auto xl:shrink-0">
            <div class="min-w-0 flex-1 sm:flex-none">
                <label for="filter_date_from"
                    class="mb-0.5 block text-[0.625rem] font-bold uppercase leading-none tracking-[0.08em] text-gray-500">Date From</label>
                <input type="date" id="filter_date_from" name="date_from" value="{{ $dateFrom }}"
                    max="{{ now()->toDateString() }}"
                    class="h-9 w-full min-w-0 border border-gray-300 rounded-lg px-2 text-sm sm:w-[8.5rem]
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
            </div>
            <div class="min-w-0 flex-1 sm:flex-none">
                <label for="filter_date_to"
                    class="mb-0.5 block text-[0.625rem] font-bold uppercase leading-none tracking-[0.08em] text-gray-500">Date To</label>
                <input type="date" id="filter_date_to" name="date_to" value="{{ $dateTo }}"
                    max="{{ now()->toDateString() }}"
                    class="h-9 w-full min-w-0 border border-gray-300 rounded-lg px-2 text-sm sm:w-[8.5rem]
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
            </div>
        </div>

        {{-- Filter / Clear --}}
        <div class="flex w-full shrink-0 items-center gap-1.5 sm:w-auto">
            <button type="submit"
                class="h-9 px-3.5 rounded-lg bg-green-700 hover:bg-green-800 text-white
                       text-sm transition whitespace-nowrap">
                Filter
            </button>
            <a href="{{ route('complaints.index') }}"
                class="h-9 px-3.5 rounded-lg inline-flex items-center bg-gray-100
                       hover:bg-gray-200 text-gray-700 text-sm transition whitespace-nowrap">
                Clear
            </a>
        </div>

        {{-- Register Complaint — far right on desktop --}}
        <div class="w-full sm:w-auto xl:ml-auto xl:shrink-0">
            <a href="{{ route('complaints.create') }}"
                class="h-9 px-3.5 rounded-lg inline-flex w-full items-center justify-center
                       bg-green-700 hover:bg-green-800 text-white text-sm font-medium
                       transition whitespace-nowrap sm:w-auto">
                + Register Complaint
            </a>
        </div>

    </div>
</form>

{{-- ── TABLE ──────────────────────────────────────── --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto max-w-full">
    <table class="w-full text-sm min-w-[1024px]">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="px-4 py-3 text-left whitespace-nowrap">Reference No.</th>
                <th class="px-4 py-3 text-left whitespace-nowrap">Date Filed</th>
                <th class="px-4 py-3 text-left">Farmer/Complainant</th>
                <th class="px-4 py-3 text-left whitespace-nowrap">RSBSA No.</th>
                <th class="px-4 py-3 text-left">Barangay</th>
                <th class="px-4 py-3 text-left">Category</th>
                <th class="px-4 py-3 text-left">Assigned Staff</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-center whitespace-nowrap">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($complaints as $complaint)
            <tr class="hover:bg-green-50 transition">

                <td class="px-4 py-3 text-gray-700 font-mono text-xs whitespace-nowrap">
                    {{ $complaint->reference_number }}
                </td>

                <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap">
                    {{ $complaint->reported_at?->format('M d, Y h:i A') }}
                </td>

                <td class="px-4 py-3 font-medium text-gray-800 max-w-[220px]">
                    @if($complaint->farmer)
                        <a href="{{ route('farmers.show', $complaint->farmer) }}"
                           class="text-green-700 hover:underline line-clamp-2">
                            {{ $complaint->farmer->full_name }}
                        </a>
                    @else
                        <span class="line-clamp-2">{{ $complaint->complainant_name }}</span>
                        <span class="block text-2xs font-medium uppercase tracking-wide text-amber-600">
                            Unverified
                        </span>
                    @endif
                </td>

                <td class="px-4 py-3 text-gray-600 font-mono text-xs whitespace-nowrap">
                    {{ $complaint->complainant_rsbsa_number ?? '—' }}
                </td>

                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                    {{ $complaint->barangay->name ?? '—' }}
                </td>

                <td class="px-4 py-3 text-gray-600 text-xs max-w-[200px]">
                    <span class="line-clamp-2" title="{{ $complaint->displayCategory() }}">
                        {{ $complaint->displayCategory() }}
                    </span>
                </td>

                <td class="px-4 py-3 text-gray-600 text-xs whitespace-nowrap">
                    {{ $complaint->assignedTo->name ?? '—' }}
                </td>

                <td class="px-4 py-3 whitespace-nowrap">
                    <span class="{{ $complaint->badgeClass() }}">
                        {{ $complaint->status }}
                    </span>
                </td>

                <td class="px-4 py-3 whitespace-nowrap">
                    <div class="flex items-center justify-center gap-1">

                        <a href="{{ route('complaints.show', $complaint) }}"
                            class="text-xs bg-green-100 text-green-700
                                   px-3 py-1.5 rounded-lg hover:bg-green-200 transition">
                            View
                        </a>

                        <a href="{{ route('complaints.edit', $complaint) }}"
                            class="text-xs bg-blue-100 text-blue-700
                                   px-3 py-1.5 rounded-lg hover:bg-blue-200 transition">
                            Edit
                        </a>

                        @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('complaints.destroy', $complaint) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="button"
                                x-data
                                @click="$dispatch('open-delete-modal', {
                                    form: $el.closest('form'),
                                    title: 'Archive Complaint?',
                                    message: 'This archives the complaint but keeps its investigation history. Continue?'
                                })"
                                class="text-xs bg-red-100 text-red-700 font-semibold
                                       px-3 py-1.5 rounded-lg hover:bg-red-200 focus:ring-2 focus:ring-red-400
                                       transition cursor-pointer">
                                Archive
                            </button>
                        </form>
                        @endif

                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9">
                    <div class="empty-state m-4">
                        <svg class="h-8 w-8 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                        </svg>
                        <p class="text-sm font-semibold text-gray-700">
                            {{ ($search || $status || $category || $dateFrom || $dateTo) ? 'No complaints match the current filters.' : 'No complaints yet.' }}
                        </p>
                        @if($search || $status || $category || $dateFrom || $dateTo)
                            <a href="{{ route('complaints.index') }}"
                                class="mt-2 text-xs text-green-700 hover:underline">
                                Clear filters
                            </a>
                        @else
                            <p class="max-w-xs text-xs text-gray-400">
                                Register a farmer complaint to begin tracking cases.
                            </p>
                        @endif
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($complaints->hasPages())
    <div class="px-5 py-4 border-t">
        {{ $complaints->links() }}
    </div>
    @endif
</div>

<p class="text-xs text-gray-400 mt-2">
    @if($complaints->total())
        Showing {{ $complaints->firstItem() }}–{{ $complaints->lastItem() }}
        of {{ $complaints->total() }} complaints
    @else
        No complaints to display
    @endif
</p>

@endsection