@extends('layouts.app')

@section('title', 'Farmer Records')
@section('header', 'Farmer Master List')

@section('content')

{{-- ── FILTERS (auto-filter) ─────────────────────── --}}
<form id="farmer-filters" method="GET" action="{{ route('farmers.index') }}"
      x-data="{
          t: null,
          submitDebounced() {
              clearTimeout(this.t);
              this.t = setTimeout(() => this.$el.requestSubmit(), 350);
          },
          submitNow() {
              clearTimeout(this.t);
              this.$el.requestSubmit();
          }
      }"
      @submit="clearTimeout(t)"
      class="mb-3 rounded-xl border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
        {{-- Search --}}
        <div class="relative min-w-0 flex-1">
            <label for="farmer-search" class="sr-only">Search farmer</label>
            <svg class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 10.6 10.6Z"/>
            </svg>
            <input id="farmer-search" type="search" name="search" value="{{ $search }}"
                placeholder="Search name or RSBSA..."
                autocomplete="off"
                @input="submitDebounced()"
                @search="submitNow()"
                class="h-9 w-full rounded-lg border border-gray-300 bg-white py-1.5 pl-8 pr-8 text-sm text-gray-800 placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20" />
            @if(filled($search))
            <a href="{{ route('farmers.index', array_filter(['barangay_id' => $barangay])) }}"
                class="absolute right-2 top-1/2 grid h-6 w-6 -translate-y-1/2 place-items-center rounded text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                title="Clear search" aria-label="Clear search">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </a>
            @endif
        </div>

        {{-- Barangay --}}
        <div class="sm:w-56">
            <label for="farmer-barangay" class="sr-only">Barangay</label>
            <select id="farmer-barangay" name="barangay_id"
                @change="submitNow()"
                class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm text-gray-800 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20">
                <option value="">All Barangays</option>
                @foreach($barangays as $b)
                <option value="{{ $b->id }}" {{ (string) $barangay === (string) $b->id ? 'selected' : '' }}>
                    {{ $b->name }}
                </option>
                @endforeach
            </select>
        </div>

        {{-- Add Farmer --}}
        <a href="{{ route('farmers.create') }}"
            class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-green-700 px-4 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600/30">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Add Farmer
        </a>
    </div>
</form>

{{-- ── ACTION TOOLBAR + TABLE ─────────────────────── --}}
<div
    x-data="farmerRecordsToolbar({
        pageIds: @js($pageIds),
        matchingTotal: @js($farmers->total()),
        editUrl: @js(route('farmers.edit', ['farmer' => '__ID__'])),
        exportUrl: @js(route('farmers.export')),
        archiveUrl: @js(route('farmers.archive')),
        restoreUrl: @js(route('farmers.restore')),
        deleteUrl: @js(route('farmers.destroy-selected')),
        showArchived: @js($showArchived),
        canDelete: @js(auth()->user()->isAdmin()),
    })"
    class="mb-2">

    {{-- Bulk forms: populated by Alpine with explicit ids or select-all-matching filters. --}}
    <form x-ref="archiveForm" method="POST" :action="archiveUrl" class="hidden">
        @csrf
        @method('PATCH')
    </form>

    <form x-ref="deleteForm" method="POST" :action="deleteUrl" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    @php
        $toolBtn = 'inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-green-600/20 disabled:cursor-not-allowed disabled:opacity-40';
        $toolIcon = 'h-3.5 w-3.5 text-gray-500';
    @endphp
    <div class="relative rounded-xl border border-gray-200 bg-white px-2.5 py-2 shadow-sm">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 lg:overflow-visible">

            <span class="inline-flex h-8 shrink-0 items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs font-medium text-gray-600" aria-live="polite">
                <span class="mr-1 font-semibold text-green-700" x-text="selectedCount">0</span>
                <span x-text="selectAllMatching ? 'selected (all matching filters)' : 'selected'">selected</span>
            </span>

            <button type="button" @click="editSelected()"
                :disabled="!canEdit"
                :title="canEdit ? 'Edit the selected farmer' : 'Select exactly one farmer to edit'"
                class="{{ $toolBtn }}">
                <svg class="{{ $toolIcon }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/>
                </svg>
                Edit
            </button>

            <div class="relative shrink-0">
                <button type="button" @click.stop="columnsOpen = !columnsOpen"
                    class="{{ $toolBtn }}">
                    <svg class="{{ $toolIcon }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z"/>
                    </svg>
                    Columns
                </button>

                <div x-show="columnsOpen" x-cloak @click.outside="columnsOpen = false"
                    x-transition.origin.top.left
                    class="fixed inset-x-3 top-20 z-50 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl lg:absolute lg:inset-auto lg:left-0 lg:top-full lg:mt-1.5 lg:w-64">
                    <div class="border-b border-gray-100 px-3 py-2">
                        <p class="text-xs font-bold uppercase tracking-wide text-gray-500">Visible columns</p>
                    </div>

                    <div class="max-h-72 space-y-1 overflow-y-auto p-2">
                        <template x-for="column in allColumns" :key="column.key">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                <input type="checkbox"
                                    :checked="visibleColumns.includes(column.key)"
                                    @change="toggleColumn(column.key)"
                                    class="rounded border-gray-300 text-green-700 focus:ring-green-500">
                                <span x-text="column.label"></span>
                            </label>
                        </template>
                    </div>

                    <div class="border-t border-gray-100 p-2">
                        <button type="button" @click="showAllColumns()"
                            class="w-full rounded-lg bg-gray-100 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                            Show all columns
                        </button>
                    </div>
                </div>
            </div>

            <button type="button" @click="exportSelected()"
                class="{{ $toolBtn }}">
                <svg class="{{ $toolIcon }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                </svg>
                Export
            </button>

            <button type="button" @click="$dispatch('open-modal', 'import-farmers')"
                class="{{ $toolBtn }}">
                <svg class="{{ $toolIcon }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M7.5 7.5 12 3m0 0 4.5 4.5M12 3v13.5"/>
                </svg>
                Import
            </button>

            <button type="button" @click="confirmArchive()"
                :disabled="!hasSelection"
                class="{{ $toolBtn }}">
                <svg class="{{ $toolIcon }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/>
                </svg>
                <span x-text="archiveLabel">Archive</span>
            </button>

            <button type="button" @click="confirmDelete()"
                :disabled="!hasSelection || !canDelete"
                :title="canDelete ? 'Move selected farmers to Trash' : 'Admin only'"
                class="inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-red-200 bg-red-600 px-2.5 text-xs font-medium text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500/20 disabled:cursor-not-allowed disabled:border-red-200 disabled:bg-white disabled:text-red-700 disabled:opacity-40">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                </svg>
                Delete
            </button>

        </div>
    </div>

    <div x-show="pageAllSelected && !selectAllMatching && matchingTotal > pageIds.length" x-cloak
        class="mb-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-900">
        All <span class="font-semibold" x-text="pageIds.length"></span> farmers on this page are selected.
        <button type="button" @click="selectAllMatchingRecords()" class="font-semibold underline hover:text-green-700">
            Select all <span x-text="matchingTotal"></span> farmers matching the current search/filters
        </button>.
    </div>
    <div x-show="selectAllMatching" x-cloak
        class="mb-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
        All <span class="font-semibold" x-text="matchingTotal"></span> farmers matching the current search/filters are selected.
        <button type="button" @click="clearSelection()" class="font-semibold underline hover:text-amber-700">Clear selection</button>.
    </div>

<div class="max-w-full overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
    <table class="w-full min-w-[1080px] text-sm">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="w-10 px-2.5 py-2 text-left align-middle">
                    <input type="checkbox"
                        x-ref="selectAll"
                        :checked="selectAllMatching || pageAllSelected"
                        @change="toggleAll($event)"
                        aria-label="Select all farmers on this page"
                        class="h-3.5 w-3.5 rounded border-white/40 bg-white/10 text-green-700 focus:ring-white">
                </th>
                <th x-show="isVisible('no')" class="w-12 px-2.5 py-2 text-left align-middle text-xs font-semibold">No.</th>
                <th x-show="isVisible('first_name')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">First Name</th>
                <th x-show="isVisible('middle_name')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Middle Name</th>
                <th x-show="isVisible('last_name')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Last Name</th>
                <th x-show="isVisible('rsbsa_number')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">RSBSA No.</th>
                <th x-show="isVisible('barangay')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farmer Address</th>
                <th x-show="isVisible('farm_location')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farm Address</th>
                <th x-show="isVisible('birthdate')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Birthdate</th>
                <th x-show="isVisible('farm_area')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farm Area</th>
                <th x-show="isVisible('geotag')" class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Geotag</th>
                <th class="w-36 px-2.5 py-2 text-center align-middle text-xs font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($farmers as $farmer)
            <tr class="transition hover:bg-green-50/60 {{ $farmer->is_duplicate ? 'bg-amber-50/50' : '' }}">

                <td class="px-2.5 py-1.5 align-middle">
                    <input type="checkbox"
                        value="{{ $farmer->id }}"
                        :checked="selectAllMatching || selected.includes({{ $farmer->id }})"
                        @change="toggleRow({{ $farmer->id }}, $event.target.checked)"
                        aria-label="Select {{ $farmer->full_name }}"
                        class="h-3.5 w-3.5 rounded border-gray-300 text-green-700 focus:ring-green-500">
                </td>

                <td x-show="isVisible('no')" class="px-2.5 py-1.5 align-middle text-xs text-gray-400 tabular-nums">
                    {{ $farmers->firstItem() + $loop->index }}
                </td>

                <td x-show="isVisible('first_name')" class="px-2.5 py-1.5 align-middle font-medium text-gray-800">
                    {{ $farmer->first_name }}
                </td>

                <td x-show="isVisible('middle_name')" class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->middle_name ?: '—' }}
                </td>

                <td x-show="isVisible('last_name')" class="px-2.5 py-1.5 align-middle font-medium text-gray-800">
                    {{ $farmer->last_name }}
                </td>

                <td x-show="isVisible('rsbsa_number')" class="px-2.5 py-1.5 align-middle font-mono text-xs text-gray-600">
                    {{ $farmer->rsbsa_number ?? '—' }}
                </td>

                <td x-show="isVisible('barangay')" class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->barangay->name ?? '—' }}
                </td>

                <td x-show="isVisible('farm_location')" class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->farm_location ?: '—' }}
                </td>

                <td x-show="isVisible('birthdate')" class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->birthdate?->format('m/d/y') ?? '—' }}
                </td>

                <td x-show="isVisible('farm_area')" class="px-2.5 py-1.5 align-middle text-gray-600 tabular-nums">
                    {{ $farmer->farm_area !== null ? rtrim(rtrim(number_format((float) $farmer->farm_area, 4), '0'), '.') . ' ha' : '—' }}
                </td>

                <td x-show="isVisible('geotag')" class="px-2.5 py-1.5 align-middle font-mono text-xs text-gray-600">
                    {{ $farmer->geotag ?: '—' }}
                </td>

                <td class="px-2.5 py-1.5 align-middle text-center">
                    <div class="flex items-center justify-center gap-1">

                        {{-- View --}}
                        <a href="{{ route('farmers.show', $farmer) }}"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-2 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                            View
                        </a>

                        {{-- Edit --}}
                        <a href="{{ route('farmers.edit', $farmer) }}"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-2 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                            Edit
                        </a>

                        {{-- Delete (moves to Trash) --}}
                        <form method="POST" action="{{ route('farmers.destroy', $farmer) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="button"
                                x-data
                                @click="$dispatch('open-delete-modal', {
                                    form: $el.closest('form'),
                                    title: 'Move Farmer to Trash?',
                                    message: 'This farmer will be moved to the Trash and permanently deleted after 30 days. You can undo this within 10 seconds.',
                                    confirmLabel: 'Move to Trash'
                               })"
                                class="inline-flex items-center rounded-md border border-red-200 bg-white px-2 py-1 text-xs font-medium text-red-700 transition hover:bg-red-50">
                                Delete
                            </button>
                        </form>

                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="12" class="px-4 py-6 text-center text-sm text-gray-500">
                    No farmer records found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($farmers->hasPages())
    <div class="border-t border-gray-100 px-3 py-2">
        {{ $farmers->links() }}
    </div>
    @endif
</div>

@if($farmers->total() > 0)
<p class="mt-2 text-xs text-gray-500">
    Showing {{ $farmers->firstItem() }}–{{ $farmers->lastItem() }} of {{ $farmers->total() }} records
</p>
@endif

{{-- Import modal --}}
<x-modal name="import-farmers" maxWidth="xl">
    <div x-data="{
            fileName: '',
            preview: null,
            loading: false,
            error: '',
            previewUrl: @js(route('farmers.import.preview')),
            reset() {
                this.fileName = '';
                this.preview = null;
                this.error = '';
                if (this.$refs.file) this.$refs.file.value = '';
            },
            async runPreview(event) {
                const file = event.target.files[0];
                this.fileName = file ? file.name : '';
                this.preview = null;
                this.error = '';
                if (!file) return;

                this.loading = true;
                const form = new FormData();
                form.append('spreadsheet', file);
                form.append('_token', @js(csrf_token()));

                try {
                    const response = await fetch(this.previewUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: form,
                    });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        this.error = data.message || data.errors?.spreadsheet?.[0] || 'The selected file could not be previewed.';
                        return;
                    }
                    this.preview = data;
                } catch (e) {
                    this.error = 'The preview request failed. Please try again.';
                } finally {
                    this.loading = false;
                }
            }
        }"
        @close-modal.window="if ($event.detail === 'import-farmers') reset()">

        <form method="POST" action="{{ route('farmers.import') }}" enctype="multipart/form-data">
            @csrf

            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <h3 class="text-base font-bold text-gray-900">Import Farmer Records</h3>
                <p class="mt-0.5 text-xs text-gray-500">
                    Select a CSV or XLSX file, review the dry-run preview, then import. No records are imported by the preview.
                </p>
            </div>

            <div class="space-y-4 px-5 py-5 sm:px-6">
                <input x-ref="file" type="file" name="spreadsheet" required accept=".csv,.txt,.xlsx"
                    @change="runPreview($event)"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />

                <div class="rounded-lg bg-green-50 p-3 text-xs text-green-800">
                    <p class="font-semibold">Supported Carmen RSBSA headers</p>
                    <p class="mt-1">
                        FIRST NAME, MIDDLE NAME, LAST NAME, SYSTEM_GENERATED_RSBSA_NUMBER,
                        FARMER ADDRESS 1, FARM ADDRESS 1, BIRTHDATE, FARM AREA, GEOTAG.
                        Header matching is case-insensitive and whitespace-tolerant.
                    </p>
                </div>

                <p class="text-xs text-gray-500">
                    Barangays are validated against the existing Carmen barangay configuration. Invalid barangays are not auto-mapped.
                    Existing RSBSA numbers (including trashed records) are never overwritten.
                </p>

                <div x-show="loading" x-cloak class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    Analyzing file…
                </div>

                <div x-show="error" x-cloak class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" x-text="error"></div>

                <template x-if="preview">
                    <div class="space-y-3 rounded-xl border border-gray-200 bg-white p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-gray-900">Dry-run preview</p>
                            <p class="text-xs text-gray-500" x-text="preview.file_name"></p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total rows</p>
                                <p class="text-lg font-bold text-gray-900" x-text="preview.total_rows"></p>
                            </div>
                            <div class="rounded-lg border border-green-200 bg-green-50 p-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-green-700">Valid</p>
                                <p class="text-lg font-bold text-green-800" x-text="preview.valid_records"></p>
                            </div>
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Invalid</p>
                                <p class="text-lg font-bold text-amber-800" x-text="preview.invalid_records"></p>
                            </div>
                            <div class="rounded-lg border border-red-200 bg-red-50 p-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-red-700">Duplicate RSBSA</p>
                                <p class="text-lg font-bold text-red-800" x-text="preview.duplicate_rsbsa"></p>
                            </div>
                        </div>

                        <div x-show="(preview.invalid_barangays || []).length" class="rounded-lg border border-amber-200 bg-amber-50 p-2">
                            <p class="text-xs font-semibold text-amber-900">Invalid barangays</p>
                            <ul class="mt-1 max-h-28 space-y-0.5 overflow-y-auto text-xs text-amber-900">
                                <template x-for="item in preview.invalid_barangays" :key="item.row + ':' + item.value">
                                    <li>
                                        Row <span class="font-semibold" x-text="item.row"></span>:
                                        "<span x-text="item.value || '(empty)'"></span>"
                                        (<span x-text="item.status"></span>)
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div x-show="(preview.missing_required_fields || []).length" class="rounded-lg border border-amber-200 bg-amber-50 p-2">
                            <p class="text-xs font-semibold text-amber-900">Missing required fields</p>
                            <ul class="mt-1 max-h-28 space-y-0.5 overflow-y-auto text-xs text-amber-900">
                                <template x-for="item in preview.missing_required_fields" :key="item.row">
                                    <li>
                                        Row <span class="font-semibold" x-text="item.row"></span>:
                                        <span x-text="(item.fields || []).join(', ')"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div x-show="(preview.errors || []).length" class="rounded-lg border border-red-200 bg-red-50 p-2">
                            <p class="text-xs font-semibold text-red-900">Row issues</p>
                            <ul class="mt-1 max-h-32 space-y-0.5 overflow-y-auto text-xs text-red-900">
                                <template x-for="(msg, i) in preview.errors" :key="i">
                                    <li x-text="msg"></li>
                                </template>
                            </ul>
                            <p x-show="preview.errors_total > preview.errors.length" class="mt-1 text-[11px] text-red-700">
                                Showing first <span x-text="preview.errors.length"></span> of <span x-text="preview.errors_total"></span> issues.
                            </p>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button" @click="$dispatch('close-modal', 'import-farmers')"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                    Cancel
                </button>
                <button type="submit"
                    :disabled="!fileName || loading"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50">
                    Import Valid Records
                </button>
            </div>
        </form>
    </div>
</x-modal>

</div>

{{-- ── UNDO TOAST ─────────────────────────────────────── --}}
{{-- Rendered only while a fresh undo payload exists (set by farmers.destroy).
     Expiry merely hides the toast — the record stays in the Trash for 30 days
     and remains restorable from there. --}}
@php($undo = session('trash_undo'))
@if(is_array($undo) && now()->timestamp <= ((int) ($undo['created_at'] ?? 0)) + 10)
<div
    x-data="{
        open: true,
        seconds: 10,
        timer: null,
        init() {
            this.timer = setInterval(() => {
                this.seconds--;
                if (this.seconds <= 0) {
                    clearInterval(this.timer);
                    this.open = false;
                }
            }, 1000);
        },
        dismiss() {
            clearInterval(this.timer);
            this.open = false;
        }
    }"
    x-show="open"
    x-cloak
    style="display:none;"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-4"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-4"
    class="fixed bottom-4 right-4 z-[10000] w-[min(92vw,26rem)]"
    role="status">
    <div class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-2xl">

        <div class="flex items-start gap-3 p-4">

            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                </svg>
            </div>

            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-gray-900">Moved to Trash</p>
                <p class="mt-0.5 truncate text-xs text-gray-600">
                    "{{ $undo['name'] }}" will be permanently deleted after 30 days.
                </p>
                <p class="mt-1 text-xs font-semibold text-amber-600 tabular">
                    Undo available for <span x-text="seconds">10</span> seconds
                </p>
            </div>

            <button type="button" @click="dismiss()"
                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                aria-label="Dismiss undo notice">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

        </div>

        <div class="flex gap-2 border-t border-amber-100 bg-amber-50/50 px-4 py-3">
            <form method="POST" action="{{ route('trash.undo') }}" class="flex-1">
                @csrf
                <input type="hidden" name="farmer_id" value="{{ $undo['id'] }}">
                <input type="hidden" name="token" value="{{ $undo['token'] }}">
                <button type="submit"
                    class="w-full rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-400 active:scale-95">
                    Undo
                </button>
            </form>
            <a href="{{ route('trash.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400 active:scale-95">
                View Trash
            </a>
        </div>

    </div>
</div>
@endif

@endsection