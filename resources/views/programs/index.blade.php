@extends('layouts.app')

@section('title', 'Master Lists')
@section('header', 'Master Lists')

@section('content')

<div class="mb-5 flex flex-wrap items-center gap-2 border-b border-gray-200">
    <a href="{{ route('programs.index') }}"
        class="border-b-2 border-green-700 px-4 py-2.5 text-sm font-semibold text-green-800">
        Programs
    </a>
</div>

<form method="GET" action="{{ route('programs.index') }}"
    class="mb-5 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <input type="text" name="q" value="{{ $search }}"
            placeholder="Search programs by name or description..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 sm:max-w-md" />

        @if($showArchived)
            <input type="hidden" name="archived" value="1">
        @endif

        <button type="submit"
            class="rounded-lg bg-green-700 px-5 py-2 text-sm font-medium text-white transition hover:bg-green-800">
            Search
        </button>

        @if($search !== '' || $showArchived)
            <a href="{{ route('programs.index') }}"
                class="rounded-lg bg-gray-100 px-5 py-2 text-sm text-gray-700 transition hover:bg-gray-200">
                Clear
            </a>
        @endif

        <div class="flex-1"></div>

        <a href="{{ route('programs.index', array_filter(['archived' => $showArchived ? null : 1, 'q' => $search])) }}"
            class="text-sm font-medium text-gray-600 underline-offset-2 hover:text-green-700 hover:underline">
            {{ $showArchived ? 'View active programs' : 'View archived programs' }}
        </a>

        @if(auth()->user()->isAdmin())
            <a href="{{ route('programs.trash') }}"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-100">
                Trash @if(($trashedCount ?? 0) > 0)<span class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-2xs font-semibold text-white">{{ $trashedCount }}</span>@endif
            </a>
        @endif

        @if(auth()->user()->isAdmin() || auth()->user()->isStaff())
            <a href="{{ route('programs.create') }}"
                class="rounded-lg bg-green-700 px-5 py-2 text-sm font-medium text-white transition hover:bg-green-800">
                + Add Program
            </a>
        @endif
    </div>
</form>

<div class="max-w-full overflow-x-auto rounded-2xl border border-gray-100 bg-white shadow-xs">
    <table class="w-full min-w-[900px] text-sm">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="px-5 py-3 text-left">Program</th>
                <th class="px-5 py-3 text-left">Description</th>
                <th class="px-5 py-3 text-center">Worksheets</th>
                <th class="px-5 py-3 text-center">Records</th>
                <th class="px-5 py-3 text-left">Created By</th>
                <th class="px-5 py-3 text-left">Last Updated</th>
                <th class="px-5 py-3 text-center">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($programs as $program)
                <tr class="transition hover:bg-green-50">
                    <td class="px-5 py-4">
                        <a href="{{ route('programs.show', $program) }}"
                            class="font-semibold text-green-800 hover:underline">
                            {{ $program->name }}
                        </a>
                        @if($program->isArchived())
                            <span class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-2xs font-semibold uppercase tracking-wide text-gray-500">
                                Archived
                            </span>
                        @endif
                    </td>

                    <td class="max-w-[22rem] px-5 py-4 text-gray-600">
                        <span class="line-clamp-2">{{ $program->description ?: '—' }}</span>
                    </td>

                    <td class="px-5 py-4 text-center font-medium text-gray-700">
                        {{ number_format($program->worksheets_count) }}
                    </td>

                    <td class="px-5 py-4 text-center font-medium text-gray-700">
                        {{ number_format($program->records_count) }}
                    </td>

                    <td class="px-5 py-4 text-xs text-gray-600">
                        {{ $program->creator->name ?? '—' }}
                    </td>

                    <td class="px-5 py-4 text-xs text-gray-400">
                        {{ $program->updated_at?->format('M d, Y h:i A') }}
                    </td>

                    <td class="px-5 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ route('programs.show', $program) }}"
                                class="rounded-lg bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700 transition hover:bg-green-200">
                                Open
                            </a>

                            @if(auth()->user()->isAdmin() || auth()->user()->isStaff())
                                <a href="{{ route('programs.edit', $program) }}"
                                    class="rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                                    Edit
                                </a>
                            @endif

                            @if(auth()->user()->isAdmin())
                                @if($program->isArchived())
                                    <form method="POST" action="{{ route('programs.restore', $program) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="rounded-lg bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-200">
                                            Restore
                                        </button>
                                    </form>
                                @else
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
                                            class="rounded-lg bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-200">
                                            Archive
                                        </button>
                                    </form>
                                @endif

                                @if($program->isArchived())
                                    <form method="POST" action="{{ route('programs.move-to-trash', $program) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button"
                                            @click="$dispatch('open-delete-modal', {
                                                form: $el.closest('form'),
                                                title: 'Move Program to Trash?',
                                                message: 'Are you sure you want to move this program to Trash? The program and its related worksheets, records, beneficiaries, and intervention references will be preserved and can be restored from Trash.',
                                                confirmLabel: 'Move to Trash',
                                                confirmButtonClass: 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
                                                iconClass: 'bg-red-100 text-red-600'
                                            })"
                                            class="rounded-lg bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-200">
                                            Move to Trash
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-14 text-center text-sm text-gray-400">
                        {{ $search !== ''
                            ? 'No programs match your search.'
                            : ($showArchived
                                ? 'No archived programs.'
                                : 'No programs yet. Create your first program to start managing worksheets.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($programs->hasPages())
        <div class="border-t px-5 py-4">
            {{ $programs->links() }}
        </div>
    @endif
</div>

@endsection
