@extends('layouts.app')

@section('title', $program->name)
@section('header', $program->name)

@section('content')

@php
    $canManage = auth()->user()->isAdmin() || auth()->user()->isStaff();
    $canArchive = auth()->user()->isAdmin();
    $restoreAddRecord = $errors->has('values') && old('_method') !== 'PATCH';
    $restoreAddWorksheet = old('_form') === 'add-worksheet' && $errors->any();
    $restoreEditWorksheet = old('_form') === 'edit-worksheet' && $errors->any();
    $activeFilterCount = count($filters) + ($search !== '' ? 1 : 0);
    $filterColumnNames = $columns->pluck('name', 'id');
@endphp

<div class="mb-3 flex flex-wrap items-center gap-2 text-xs text-gray-500">
    <a href="{{ route('programs.index') }}" class="font-medium text-green-700 hover:underline">
        Master Lists
    </a>
    <span>/</span>
    <span class="font-medium text-gray-700">{{ $program->name }}</span>
    @if($program->isArchived())
        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-2xs font-semibold uppercase tracking-wide text-gray-500">
            Archived
        </span>
    @endif
</div>

@if($errors->any())
    <div class="mb-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-1 list-inside list-disc space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-3 rounded-xl border border-gray-200 bg-white px-3 py-2.5 shadow-xs sm:px-4">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="truncate text-base font-bold tracking-tight text-green-800 sm:text-lg">{{ $program->name }}</h2>
            <p class="mt-0.5 max-w-3xl text-xs text-gray-600">
                {{ $program->description ?: 'No description provided.' }}
            </p>
            <p class="mt-1 text-2xs text-gray-400">
                Created by {{ $program->creator->name ?? '—' }}
                · {{ $worksheets->count() }} active worksheet(s)
                · {{ number_format($program->records()->count()) }} total record(s)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            @if($canManage)
                <a href="{{ route('programs.edit', $program) }}"
                    class="inline-flex h-8 items-center rounded-lg bg-gray-100 px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                    Edit Program
                </a>
            @endif

            @if($canArchive && ! $program->isArchived())
                <form method="POST" action="{{ route('programs.archive', $program) }}">
                    @csrf
                    @method('PATCH')
                    <button type="button"
                        @click="$dispatch('open-delete-modal', {
                            form: $el.closest('form'),
                            title: 'Archive Program?',
                            message: 'The program will be hidden from the active list. Its worksheets and records are kept and can be restored later.',
                            confirmLabel: 'Archive Program',
                            confirmButtonClass: 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500',
                            iconClass: 'bg-amber-100 text-amber-600'
                        })"
                        class="inline-flex h-8 items-center rounded-lg bg-amber-100 px-3 text-xs font-semibold text-amber-700 transition hover:bg-amber-200">
                        Archive Program
                    </button>
                </form>
            @endif

            @if($canArchive && $program->isArchived())
                <form method="POST" action="{{ route('programs.restore', $program) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="inline-flex h-8 items-center rounded-lg bg-emerald-100 px-3 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-200">
                        Restore Program
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

{{-- Worksheet tabs --}}
<div class="mb-3 flex items-center gap-2 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-xs">
    <div class="flex min-w-0 flex-1 items-center gap-1 overflow-x-auto">
        @forelse($worksheets as $worksheetTab)
            <a href="{{ route('programs.show', ['program' => $program, 'worksheet' => $worksheetTab->id]) }}"
                class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition
                    {{ $worksheet && $worksheet->id === $worksheetTab->id
                        ? 'bg-green-700 text-white shadow-sm'
                        : 'bg-gray-50 text-gray-600 hover:bg-green-50 hover:text-green-800' }}">
                {{ $worksheetTab->name }}
                <span class="ml-1 text-2xs {{ $worksheet && $worksheet->id === $worksheetTab->id ? 'text-green-100' : 'text-gray-400' }}">
                    ({{ number_format($worksheetTab->records_count) }})
                </span>
            </a>
        @empty
            <span class="px-2 py-1.5 text-xs text-gray-400">No worksheets yet.</span>
        @endforelse
    </div>

    @if($canManage)
        <button type="button"
            @click="$dispatch('open-modal', 'add-worksheet')"
            class="inline-flex h-8 shrink-0 items-center whitespace-nowrap rounded-lg bg-green-700 px-3 text-xs font-semibold text-white transition hover:bg-green-800">
            + Add Worksheet
        </button>
    @endif
</div>

@if($canArchive && $archivedWorksheets->isNotEmpty())
    <details class="mb-3 rounded-xl border border-gray-200 bg-gray-50 p-3">
        <summary class="cursor-pointer text-xs font-semibold uppercase tracking-wide text-gray-500 hover:text-green-700">
            Archived worksheets ({{ $archivedWorksheets->count() }})
        </summary>

        <div class="mt-2 flex flex-wrap gap-2">
            @foreach($archivedWorksheets as $archivedWorksheet)
                <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5">
                    <span class="text-sm font-medium text-gray-600">{{ $archivedWorksheet->name }}</span>
                    <span class="text-2xs text-gray-400">{{ number_format($archivedWorksheet->records_count) }} records</span>
                    <form method="POST" action="{{ route('worksheets.restore', $archivedWorksheet) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="rounded-md bg-emerald-100 px-2.5 py-1 text-2xs font-semibold text-emerald-700 transition hover:bg-emerald-200">
                            Restore
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </details>
@endif

@if(! $worksheet)
    <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center shadow-xs">
        <p class="text-sm font-semibold text-gray-700">This program has no worksheets yet.</p>
        <p class="mt-1 text-sm text-gray-500">
            Create a worksheet for each variety, batch, barangay, or dataset you need to track.
        </p>
        @if($canManage)
            <button type="button"
                @click="$dispatch('open-modal', 'add-worksheet')"
                class="mt-4 inline-flex h-9 items-center rounded-lg bg-green-700 px-4 text-sm font-semibold text-white transition hover:bg-green-800">
                + Add Worksheet
            </button>
        @endif
    </div>
@else
    {{-- Active worksheet toolbar --}}
    <div class="mb-3 rounded-xl border border-gray-200 bg-white px-3 py-2.5 shadow-xs sm:px-4">
        <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                <h3 class="max-w-full truncate text-sm font-bold text-gray-900 sm:text-base">{{ $worksheet->name }}</h3>
                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-2xs font-semibold text-gray-600">
                    {{ $columns->count() }} columns
                </span>
                <span class="inline-flex items-center rounded-full bg-green-50 px-2 py-0.5 text-2xs font-semibold text-green-700">
                    {{ number_format($records?->total() ?? 0) }} records
                </span>
                @if($worksheet->isArchived())
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-2xs font-semibold text-amber-700">
                        Archived
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @if($canManage)
                    <button type="button"
                        @click="$dispatch('open-modal', 'rename-worksheet')"
                        class="inline-flex h-8 items-center rounded-lg bg-gray-100 px-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                        Edit
                    </button>

                    <button type="button"
                        @click="$dispatch('open-modal', 'manage-columns')"
                        class="inline-flex h-8 items-center rounded-lg bg-gray-100 px-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                        Columns
                    </button>
                @endif

                <a href="{{ route('worksheets.export', $worksheet) }}"
                    class="inline-flex h-8 items-center rounded-lg bg-green-100 px-2.5 text-xs font-semibold text-green-700 transition hover:bg-green-200">
                    Export Excel
                </a>

                @if($canManage)
                    <button type="button"
                        @click="$dispatch('open-modal', 'import-worksheet')"
                        class="inline-flex h-8 items-center rounded-lg bg-green-100 px-2.5 text-xs font-semibold text-green-700 transition hover:bg-green-200">
                        Import
                    </button>
                @endif

                @if($canArchive)
                    @if(! $worksheet->isArchived())
                        <form method="POST" action="{{ route('worksheets.archive', $worksheet) }}">
                            @csrf
                            @method('PATCH')
                            <button type="button"
                                @click="$dispatch('open-delete-modal', {
                                    form: $el.closest('form'),
                                    title: 'Archive Worksheet?',
                                    message: 'The worksheet will be hidden but its columns and records are kept.',
                                    confirmLabel: 'Archive Worksheet',
                                    confirmButtonClass: 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500',
                                    iconClass: 'bg-amber-100 text-amber-600'
                                })"
                                class="inline-flex h-8 items-center rounded-lg bg-amber-100 px-2.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-200">
                                Archive
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('worksheets.destroy', $worksheet) }}">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                            @click="$dispatch('open-delete-modal', {
                                form: $el.closest('form'),
                                title: 'Delete Worksheet Permanently?',
                                message: 'This permanently deletes the worksheet, its columns, and all of its records. This cannot be undone.',
                                confirmLabel: 'Delete Worksheet',
                                confirmButtonClass: 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
                                iconClass: 'bg-red-100 text-red-600'
                            })"
                            class="inline-flex h-8 items-center rounded-lg bg-red-100 px-2.5 text-xs font-semibold text-red-700 transition hover:bg-red-200">
                            Delete
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Document details (collapsed by default) --}}
    <details class="group mb-3 rounded-xl border border-gray-200 bg-white shadow-xs">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2.5 sm:px-4 [&::-webkit-details-marker]:hidden">
            <span class="flex min-w-0 items-center gap-2">
                <span class="text-2xs font-bold uppercase tracking-wide text-gray-400">Document details</span>
                <span class="truncate text-xs font-semibold text-green-800">{{ $worksheet->document_title ?: 'No document title' }}</span>
            </span>
            <svg class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200 group-open:rotate-180"
                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
            </svg>
        </summary>

        <div class="border-t border-gray-100 px-3 py-3 sm:px-4">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs sm:grid-cols-3 lg:grid-cols-6">
                <div>
                    <dt class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Province</dt>
                    <dd class="mt-0.5 font-medium text-gray-700">{{ $worksheet->province ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Municipality</dt>
                    <dd class="mt-0.5 font-medium text-gray-700">{{ $worksheet->municipality ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Date</dt>
                    <dd class="mt-0.5 font-medium text-gray-700">
                        @if($worksheet->document_date)
                            <time datetime="{{ $worksheet->document_date->toDateString() }}">
                                {{ $worksheet->document_date->format('F j, Y') }}
                            </time>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Revision No.</dt>
                    <dd class="mt-0.5 font-medium text-gray-700">{{ $worksheet->revision_number ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Prepared By</dt>
                    <dd class="mt-0.5 font-medium text-gray-700">{{ $worksheet->prepared_by ?: '—' }}</dd>
                </div>
                <div class="col-span-2 sm:col-span-3 lg:col-span-1">
                    <dt class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Remarks</dt>
                    <dd class="mt-0.5 truncate font-medium text-gray-700" title="{{ $worksheet->remarks }}">{{ $worksheet->remarks ?: '—' }}</dd>
                </div>
            </dl>
        </div>
    </details>

    @if($columns->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center shadow-xs">
            <p class="text-sm font-semibold text-gray-700">No columns yet.</p>
            <p class="mt-1 text-sm text-gray-500">
                Add columns to define the structure of this worksheet. Different worksheets can have different columns.
            </p>
            @if($canManage)
                <button type="button"
                    @click="$dispatch('open-modal', 'add-column')"
                    class="mt-4 inline-flex h-9 items-center rounded-lg bg-green-700 px-4 text-sm font-semibold text-white transition hover:bg-green-800">
                    + Add Column
                </button>
            @endif
        </div>
    @else
        {{-- Search, filters and record actions --}}
        <form method="GET" action="{{ route('programs.show', ['program' => $program]) }}"
            x-data="{ filtersOpen: {{ $filters !== [] ? 'true' : 'false' }} }"
            class="mb-3 rounded-xl border border-gray-200 bg-white px-3 py-2.5 shadow-xs sm:px-4">
            <input type="hidden" name="worksheet" value="{{ $worksheet->id }}">

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative min-w-[12rem] flex-1">
                    <svg class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                        fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 10.6 10.6Z"/>
                    </svg>
                    <input type="text" name="q" value="{{ $search }}"
                        placeholder="Search all values in this worksheet..."
                        class="h-9 w-full rounded-lg border border-gray-300 pl-8 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                </div>

                <button type="submit"
                    class="inline-flex h-9 items-center rounded-lg bg-green-700 px-3.5 text-xs font-semibold text-white transition hover:bg-green-800">
                    Search
                </button>

                <button type="button"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen.toString()"
                    aria-controls="worksheet-filter-panel"
                    :class="filtersOpen ? 'border-green-300 bg-green-50 text-green-800' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z"/>
                    </svg>
                    Filters
                    @if($activeFilterCount > 0)
                        <span class="inline-flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-green-700 px-1 text-2xs font-bold text-white">
                            {{ $activeFilterCount }}
                        </span>
                    @endif
                </button>

                @if($search !== '' || $filters !== [])
                    <a href="{{ route('programs.show', ['program' => $program, 'worksheet' => $worksheet->id]) }}"
                        class="inline-flex h-9 items-center rounded-lg bg-gray-100 px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                        Clear Filters
                    </a>
                @endif

                <div class="ml-auto"></div>

                @if($canManage)
                    <button type="button"
                        @click="$dispatch('open-modal', 'add-record')"
                        class="inline-flex h-9 items-center rounded-lg bg-green-700 px-3.5 text-xs font-semibold text-white transition hover:bg-green-800">
                        + Add Record
                    </button>
                @endif
            </div>

            @if($activeFilterCount > 0)
                <div class="mt-2 flex flex-wrap items-center gap-1.5 border-t border-gray-100 pt-2">
                    <span class="text-2xs font-semibold uppercase tracking-wide text-gray-400">Active:</span>
                    @if($search !== '')
                        <span class="badge badge-primary" title="Search: {{ $search }}">Search: {{ $search }}</span>
                    @endif
                    @foreach($filters as $columnId => $value)
                        @if($filterColumnNames->has($columnId))
                            <span class="badge badge-neutral" title="{{ $filterColumnNames[$columnId] }}: {{ $value }}">
                                {{ $filterColumnNames[$columnId] }}: {{ $value }}
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif

            <div id="worksheet-filter-panel" x-show="filtersOpen" x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="mt-2 border-t border-gray-100 pt-2">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach($columns as $column)
                        <label class="block min-w-0 text-2xs font-semibold uppercase tracking-wide text-gray-500">
                            <span class="block truncate" title="{{ $column->name }}">{{ $column->name }}</span>
                            <input type="text" name="filters[{{ $column->id }}]"
                                value="{{ $filters[$column->id] ?? '' }}"
                                placeholder="Filter..."
                                class="mt-1 h-9 w-full rounded-lg border border-gray-300 px-2.5 text-sm font-normal normal-case tracking-normal text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500" />
                        </label>
                    @endforeach
                </div>

                <div class="mt-2 flex justify-end">
                    <button type="submit"
                        class="inline-flex h-8 items-center rounded-lg bg-gray-800 px-3 text-xs font-semibold text-white transition hover:bg-gray-900">
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>

        <div class="max-w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
            <div class="app-scroll max-h-[65vh] overflow-auto">
                <table class="worksheet-table">
                    <caption class="sr-only">Records for {{ $worksheet->name }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">No.</th>
                            @foreach($columns as $column)
                                <th scope="col">{{ $column->name }}</th>
                            @endforeach
                            <th scope="col" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            @php($values = $record->valuesByColumn())
                            <tr>
                                <td class="whitespace-nowrap text-xs text-gray-400">
                                    {{ ($records->firstItem() ?? 1) + $loop->index }}
                                </td>

                                @foreach($columns as $column)
                                    @php($value = $values[$column->id] ?? '')
                                    <td class="{{ $column->type === 'number' ? 'text-right tabular-nums' : '' }}">
                                        <div class="max-w-[22rem] truncate" title="{{ $value !== '' ? $value : '—' }}">
                                            {{ $value !== '' ? $value : '—' }}
                                        </div>
                                    </td>
                                @endforeach

                                <td class="whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($canManage)
                                            <button type="button"
                                                @click="$dispatch('open-modal', 'edit-record-{{ $record->id }}')"
                                                class="inline-flex h-7 items-center rounded-md bg-green-100 px-2.5 text-2xs font-semibold text-green-700 transition hover:bg-green-200">
                                                Edit
                                            </button>
                                        @endif

                                        <form method="POST" action="{{ route('worksheet-records.destroy', $record) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                @click="$dispatch('open-delete-modal', {
                                                    form: $el.closest('form'),
                                                    title: 'Delete Record?',
                                                    message: 'This permanently deletes this record from the worksheet. This cannot be undone.',
                                                    confirmLabel: 'Delete Record'
                                                })"
                                                class="inline-flex h-7 items-center rounded-md bg-red-100 px-2.5 text-2xs font-semibold text-red-700 transition hover:bg-red-200">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $columns->count() + 2 }}" class="px-5 py-12 text-center text-sm text-gray-400">
                                    {{ $search !== '' || $filters !== []
                                        ? 'No records match your search or filters.'
                                        : 'No records yet. Use “Add Record” to enter the first row.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($records && $records->hasPages())
                <div class="pagination border-t border-gray-100 px-3 py-2">
                    {{ $records->links() }}
                </div>
            @endif
        </div>

        {{-- Add record modal --}}
        @if($canManage)
            <x-modal name="add-record" maxWidth="lg">
                <form method="POST" action="{{ route('worksheet-records.store', $worksheet) }}">
                    @csrf

                    <div class="flex items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Add Record</h3>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $worksheet->name }}</p>
                        </div>
                        <button type="button" @click="$dispatch('close-modal', 'add-record')"
                            class="text-gray-400 transition hover:text-gray-600" aria-label="Close">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="max-h-[65vh] space-y-3 overflow-y-auto px-5 py-5 sm:px-6">
                        @foreach($columns as $column)
                            <label class="block text-sm font-medium text-gray-700">
                                {{ $column->name }}
                                <span class="text-2xs font-normal uppercase text-gray-400">{{ $column->type }}</span>
                                <input type="text" name="values[{{ $column->id }}]"
                                    value="{{ old('values.'.$column->id) }}"
                                    @if($column->type === 'number') inputmode="decimal" @endif
                                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                            </label>
                        @endforeach
                    </div>

                    <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" @click="$dispatch('close-modal', 'add-record')"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                            Cancel
                        </button>
                        <button type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
                            Save Record
                        </button>
                    </div>
                </form>
            </x-modal>

            {{-- Edit record modals --}}
            @foreach($records as $record)
                @php($values = $record->valuesByColumn())
                <x-modal name="edit-record-{{ $record->id }}" maxWidth="lg">
                    <form method="POST" action="{{ route('worksheet-records.update', $record) }}">
                        @csrf
                        @method('PATCH')

                        <div class="flex items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Edit Record</h3>
                                <p class="mt-0.5 text-xs text-gray-500">Row {{ ($records->firstItem() ?? 1) + $loop->index }}</p>
                            </div>
                            <button type="button" @click="$dispatch('close-modal', 'edit-record-{{ $record->id }}')"
                                class="text-gray-400 transition hover:text-gray-600" aria-label="Close">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <div class="max-h-[65vh] space-y-3 overflow-y-auto px-5 py-5 sm:px-6">
                            @foreach($columns as $column)
                                <label class="block text-sm font-medium text-gray-700">
                                    {{ $column->name }}
                                    <span class="text-2xs font-normal uppercase text-gray-400">{{ $column->type }}</span>
                                    <input type="text" name="values[{{ $column->id }}]"
                                        value="{{ $values[$column->id] ?? '' }}"
                                        @if($column->type === 'number') inputmode="decimal" @endif
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                                </label>
                            @endforeach
                        </div>

                        <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                            <button type="button" @click="$dispatch('close-modal', 'edit-record-{{ $record->id }}')"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                                Cancel
                            </button>
                            <button type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </x-modal>
            @endforeach
        @endif
    @endif
@endif

{{-- Add worksheet modal --}}
@if($canManage)
    <x-modal name="add-worksheet" maxWidth="lg">
        <form method="POST" action="{{ route('worksheets.store', $program) }}"
            x-data="{ submitting: false }"
            @submit="submitting = true">
            @csrf
            <input type="hidden" name="_form" value="add-worksheet">

            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <h3 class="text-base font-bold text-gray-900">Add Worksheet</h3>
                <p class="mt-0.5 text-xs text-gray-500">{{ $program->name }}</p>
            </div>

            <div class="px-5 py-5 sm:px-6">
                <label class="block text-sm font-medium text-gray-700">
                    Worksheet Name <span class="text-red-600">*</span>
                    <input type="text" name="name" required maxlength="150"
                        value="{{ old('name') }}"
                        placeholder="e.g. BIGANTE"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                </label>
                <p class="mt-1 text-xs text-gray-500">
                    Worksheet names must be unique within this program.
                </p>

                @include('worksheets._document-fields', ['documentWorksheet' => null])
            </div>

            <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button" @click="$dispatch('close-modal', 'add-worksheet')"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                    Cancel
                </button>
                <button type="submit"
                    :disabled="submitting"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60">
                    Create Worksheet
                </button>
            </div>
        </form>
    </x-modal>
@endif

@if($canManage && $worksheet)
    {{-- Rename worksheet modal --}}
    <x-modal name="rename-worksheet" maxWidth="lg">
        <form method="POST" action="{{ route('worksheets.update', $worksheet) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_form" value="edit-worksheet">

            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <h3 class="text-base font-bold text-gray-900">Edit Worksheet</h3>
            </div>

            <div class="px-5 py-5 sm:px-6">
                <label class="block text-sm font-medium text-gray-700">
                    Worksheet Name <span class="text-red-600">*</span>
                    <input type="text" name="name" required maxlength="150"
                        value="{{ old('name', $worksheet->name) }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                </label>

                @include('worksheets._document-fields', ['documentWorksheet' => $worksheet])
            </div>

            <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button" @click="$dispatch('close-modal', 'rename-worksheet')"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                    Cancel
                </button>
                <button type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
                    Save Changes
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Column manager --}}
    <x-modal name="manage-columns" maxWidth="2xl">
        <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
            <h3 class="text-base font-bold text-gray-900">Manage Columns</h3>
            <p class="mt-0.5 text-xs text-gray-500">
                Add, rename, or reorder the columns for {{ $worksheet->name }}.
            </p>
        </div>

        <div class="max-h-[65vh] space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
            <form method="POST" action="{{ route('worksheet-columns.store', $worksheet) }}"
                class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                @csrf
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Add Column</p>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input type="text" name="name" required maxlength="150"
                        placeholder="Column name (e.g. Farmer Name)"
                        class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                    <select name="type"
                        class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="text">Text</option>
                        <option value="number">Number</option>
                        <option value="date">Date</option>
                    </select>
                    <button type="submit"
                        class="rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-800">
                        Add
                    </button>
                </div>
            </form>

            <div class="space-y-2">
                @foreach($columns as $column)
                    <div class="flex flex-col gap-2 rounded-xl border border-gray-200 p-3 sm:flex-row sm:items-center">
                        <form method="POST" action="{{ route('worksheet-columns.update', $column) }}"
                            class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="name" required maxlength="150"
                                value="{{ $column->name }}"
                                class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                            <select name="type"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                                @foreach(\App\Models\WorksheetColumn::TYPES as $type)
                                    <option value="{{ $type }}" @selected($column->type === $type)>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                class="rounded-lg bg-gray-800 px-3 py-2 text-xs font-semibold text-white transition hover:bg-gray-900">
                                Save
                            </button>
                        </form>

                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('worksheet-columns.move', $column) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" @disabled($loop->first)
                                    class="rounded-lg bg-gray-100 px-2.5 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-40"
                                    title="Move left">
                                    ←
                                </button>
                            </form>

                            <form method="POST" action="{{ route('worksheet-columns.move', $column) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" @disabled($loop->last)
                                    class="rounded-lg bg-gray-100 px-2.5 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-40"
                                    title="Move right">
                                    →
                                </button>
                            </form>

                            @if($canArchive)
                                <form method="POST" action="{{ route('worksheet-columns.destroy', $column) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                        @click="$dispatch('open-delete-modal', {
                                            form: $el.closest('form'),
                                            title: 'Delete Column?',
                                            message: 'The column and every value stored in it will be permanently deleted. This cannot be undone.',
                                            confirmLabel: 'Delete Column'
                                        })"
                                        class="rounded-lg bg-red-100 px-2.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-200">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end bg-gray-50 px-5 py-4 sm:px-6">
            <button type="button" @click="$dispatch('close-modal', 'manage-columns')"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                Close
            </button>
        </div>
    </x-modal>

    {{-- Import modal --}}
    <x-modal name="import-worksheet" maxWidth="md">
        <form method="POST" action="{{ route('worksheets.import', $worksheet) }}"
            enctype="multipart/form-data">
            @csrf

            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <h3 class="text-base font-bold text-gray-900">Import Records</h3>
                <p class="mt-0.5 text-xs text-gray-500">
                    Upload a spreadsheet to preview it before importing.
                </p>
            </div>

            <div class="space-y-3 px-5 py-5 sm:px-6">
                <input type="file" name="spreadsheet" required accept=".csv,.txt,.xlsx"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />

                <div class="rounded-lg bg-green-50 p-3 text-xs text-green-800">
                    <p class="font-semibold">Column handling</p>
                    <p class="mt-1">
                        Existing headers are matched automatically. If this worksheet has no columns,
                        columns are created from the file headers.
                    </p>
                </div>

                <p class="text-xs text-gray-500">
                    Nothing is imported yet. You will choose the sheet, review the mapping, and
                    confirm on the next page.
                </p>
            </div>

            <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button" @click="$dispatch('close-modal', 'import-worksheet')"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                    Cancel
                </button>
                <button type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
                    Preview Import
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Add column shortcut modal --}}
    <x-modal name="add-column" maxWidth="md">
        <form method="POST" action="{{ route('worksheet-columns.store', $worksheet) }}">
            @csrf
            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <h3 class="text-base font-bold text-gray-900">Add Column</h3>
                <p class="mt-0.5 text-xs text-gray-500">{{ $worksheet->name }}</p>
            </div>

            <div class="px-5 py-5 sm:px-6">
                <label class="block text-sm font-medium text-gray-700">
                    Column Name <span class="text-red-600">*</span>
                    <input type="text" name="name" required maxlength="150"
                        placeholder="e.g. Farmer Name"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                </label>

                <label class="mt-3 block text-sm font-medium text-gray-700">
                    Type
                    <select name="type"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="text">Text</option>
                        <option value="number">Number</option>
                        <option value="date">Date</option>
                    </select>
                </label>
            </div>

            <div class="flex flex-col-reverse gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button" @click="$dispatch('close-modal', 'add-column')"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                    Cancel
                </button>
                <button type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
                    Add Column
                </button>
            </div>
        </form>
    </x-modal>
@endif

@if($restoreAddRecord)
    <div x-data x-init="$dispatch('open-modal', 'add-record')"></div>
@endif

@if($restoreAddWorksheet)
    <div x-data x-init="$dispatch('open-modal', 'add-worksheet')"></div>
@endif

@if($restoreEditWorksheet)
    <div x-data x-init="$dispatch('open-modal', 'rename-worksheet')"></div>
@endif

@endsection
