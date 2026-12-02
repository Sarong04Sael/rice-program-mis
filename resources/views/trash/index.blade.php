@extends('layouts.app')

@section('title', 'Trash — Farmer Records')
@section('header', 'Trash — Farmer Records')

@section('content')

<div class="mb-5 flex flex-wrap items-center gap-2 border-b border-gray-200">
    <a href="{{ route('trash.index', ['type' => 'farmers']) }}"
        class="border-b-2 border-green-700 px-4 py-2.5 text-sm font-semibold text-green-800">
        Farmer Records
    </a>
    <a href="{{ route('trash.index', ['type' => 'programs']) }}"
        class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-gray-600 hover:text-green-800">
        Programs
    </a>
</div>

<div class="bg-white rounded-2xl shadow-sm p-4 mb-5">
    <div class="flex items-start gap-3">
        <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-600">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="min-w-0 flex-1 text-sm text-gray-600 leading-relaxed">
            <p>
                Farmer records deleted from <strong>Farmer Records</strong> stay here for
                <strong>30 days</strong>, then a scheduled cleanup permanently deletes them.
                You can restore any record below at any time during that window, or permanently
                delete one immediately with the confirmation dialog.
            </p>
            <p class="mt-1 text-xs text-gray-400">
                Records that still have related complaints cannot be permanently
                deleted — they are preserved to protect that history.
            </p>
        </div>
    </div>
</div>

<form method="GET" action="{{ route('trash.index') }}"
      class="bg-white rounded-2xl shadow-sm p-4 mb-5">
    <input type="hidden" name="type" value="farmers">
    <div class="flex flex-wrap items-end gap-2">
        <input type="text" name="search" value="{{ $search }}"
            placeholder="Search name or RSBSA..."
            class="w-full sm:w-auto sm:flex-1 border border-gray-300 rounded-lg px-3 py-2 h-10
                   text-sm focus:outline-none focus:ring-2 focus:ring-amber-500" />

        <button type="submit"
            class="bg-amber-500 hover:bg-amber-600 text-white text-sm px-5 h-10 rounded-lg transition">
            Filter
        </button>
        <a href="{{ route('trash.index', ['type' => 'farmers']) }}"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 h-10 inline-flex items-center rounded-lg transition">
            Clear
        </a>
        <div class="flex-1"></div>
        <a href="{{ route('farmers.index') }}"
            class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium px-5 h-10 inline-flex items-center rounded-lg transition">
            Back to Farmer Records
        </a>
    </div>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto max-w-full">
    <table class="w-full text-sm min-w-[900px]">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="px-4 py-3 text-left">#</th>
                <th class="px-4 py-3 text-left">RSBSA No.</th>
                <th class="px-4 py-3 text-left">Full Name</th>
                <th class="px-4 py-3 text-left">Barangay</th>
                <th class="px-4 py-3 text-left">Deleted At</th>
                <th class="px-4 py-3 text-left">Days Remaining</th>
                <th class="px-4 py-3 text-left">Related Records</th>
                <th class="px-4 py-3 text-center">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($trashedFarmers as $farmer)

                @php
                    $expiresAt = $farmer->deleted_at->copy()->addDays(30);
                    $secondsLeft = $expiresAt->getTimestamp() - now()->getTimestamp();
                    $daysRemaining = (int) ceil($secondsLeft / 86400);
                    $interventionsCount = $farmer->interventions_count ?? 0;
                    $complaintsCount = $farmer->complaints_count ?? 0;
                    $hasRelated = $interventionsCount > 0 || $complaintsCount > 0;
                    $isBlocked = $complaintsCount > 0;
                @endphp

            <tr class="hover:bg-amber-50/50 transition bg-gray-50/50">

                <td class="px-4 py-3 text-gray-400">
                    {{ $trashedFarmers->firstItem() + $loop->index }}
                </td>

                <td class="px-4 py-3 text-gray-600 font-mono text-xs">
                    {{ $farmer->rsbsa_number ?? '—' }}
                </td>

                <td class="px-4 py-3 font-medium text-gray-800">
                    {{ $farmer->full_name }}
                </td>

                <td class="px-4 py-3 text-gray-600">
                    {{ $farmer->barangay->name ?? '—' }}
                </td>

                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                    {{ $farmer->deleted_at->format('M d, Y h:i A') }}
                </td>

                <td class="px-4 py-3">
                    @if($secondsLeft <= 0)
                        <span class="px-2 py-1 rounded-full text-xs font-medium badge-pending">
                            Expired — pending deletion
                        </span>
                    @else
                        <span class="px-2 py-1 rounded-full text-xs font-medium badge-warning">
                            {{ $daysRemaining }} {{ $daysRemaining === 1 ? 'day' : 'days' }}
                        </span>
                    @endif
                    <p class="mt-1 text-2xs text-gray-400">
                        Permanently deleted on {{ $expiresAt->format('M d, Y') }} if not restored.
                    </p>
                </td>

                <td class="px-4 py-3">
                    @if($hasRelated)
                        <span class="px-2 py-1 rounded-full text-xs font-medium badge-pending">
                            {{ ($farmer->interventions_count ?? 0) > 0 ? $farmer->interventions_count.' intervention(s)' : '' }}
                            {{ (($farmer->interventions_count ?? 0) > 0 && ($farmer->complaints_count ?? 0) > 0) ? ' • ' : '' }}
                            {{ ($farmer->complaints_count ?? 0) > 0 ? $farmer->complaints_count.' complaint(s)' : '' }}
                        </span>
                        <p class="mt-1 text-2xs text-gray-400">
                            @if($isBlocked)
                                Permanently deleting is blocked while complaints exist.
                            @else
                                Intervention history will be kept and detached from this farmer.
                            @endif
                        </p>
                    @else
                        <span class="text-gray-400">—</span>
                    @endif
                </td>

                <td class="px-4 py-3">
                    <div class="flex items-center justify-center gap-1">

                        <form method="POST" action="{{ route('trash.restore', $farmer) }}">
                            @csrf
                            <button type="submit"
                                class="text-xs bg-amber-100 text-amber-700 font-semibold
                                       px-3 py-1.5 min-h-[36px] rounded-lg hover:bg-amber-200 focus:ring-2 focus:ring-amber-400
                                       transition cursor-pointer">
                                Restore
                            </button>
                        </form>

                        @if($isBlocked)
                            <button type="button" disabled
                                title="Cannot be permanently deleted while related complaints exist."
                                class="text-xs bg-gray-100 text-gray-400 font-semibold
                                       px-3 py-1.5 min-h-[36px] rounded-lg cursor-not-allowed">
                                Delete Permanently
                            </button>
                        @else
                            <form method="POST" action="{{ route('trash.force-delete', $farmer) }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="button"
                                    x-data
                                    @click="$dispatch('open-delete-modal', {
                                        form: $el.closest('form'),
                                        title: 'Permanently Delete Farmer?',
                                        message: 'This permanently and immediately removes this farmer record from the Trash. This cannot be undone.',
                                        confirmLabel: 'Delete Permanently'
                                    })"
                                    class="text-xs bg-red-100 text-red-700 font-semibold
                                           px-3 py-1.5 min-h-[36px] rounded-lg hover:bg-red-200 focus:ring-2 focus:ring-red-400
                                           transition cursor-pointer">
                                    Delete Permanently
                                </button>
                            </form>
                        @endif

                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8"
                    class="px-5 py-12 text-center text-gray-400 text-sm">
                    The Trash is empty. Deleted farmer records will appear here.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($trashedFarmers->hasPages())
    <div class="px-5 py-4 border-t">
        {{ $trashedFarmers->links() }}
    </div>
    @endif
</div>

<p class="text-xs text-gray-400 mt-3">
    Showing {{ $trashedFarmers->firstItem() }}–{{ $trashedFarmers->lastItem() }}
    of {{ $trashedFarmers->total() }} records in the Trash
</p>

@endsection
