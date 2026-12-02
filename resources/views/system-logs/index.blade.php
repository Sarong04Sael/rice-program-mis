@extends('layouts.app')

@section('title', 'System Logs')
@section('header', 'System Logs')

@section('content')

{{-- ── FILTERS ─────────────────────────────────────── --}}
<form method="GET" action="{{ route('system-logs.index') }}"
      class="bg-white rounded-2xl shadow p-4 mb-5">

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">

        {{-- User --}}
        <div>
            <select name="user_id"
                class="w-full border border-gray-300 rounded-lg px-3 py-2
                       text-sm focus:outline-none focus:ring-2
                       focus:ring-green-500">
                <option value="">All Users</option>
                @foreach($users as $u)
                <option value="{{ $u->id }}"
                    {{ $userId == $u->id ? 'selected' : '' }}>
                    {{ $u->name }}
                </option>
                @endforeach
            </select>
        </div>

        {{-- Module --}}
        <div>
            <select name="module"
                class="w-full border border-gray-300 rounded-lg px-3 py-2
                       text-sm focus:outline-none focus:ring-2
                       focus:ring-green-500">
                <option value="">All Modules</option>
                @foreach($modules as $m)
                <option value="{{ $m }}"
                    {{ $module === $m ? 'selected' : '' }}>
                    {{ $m }}
                </option>
                @endforeach
            </select>
        </div>

        {{-- Date From --}}
        <div>
            <input type="date" name="date_from" value="{{ $dateFrom }}"
                class="w-full border border-gray-300 rounded-lg px-3 py-2
                       text-sm focus:outline-none focus:ring-2
                       focus:ring-green-500" />
        </div>

        {{-- Date To --}}
        <div>
            <input type="date" name="date_to" value="{{ $dateTo }}"
                class="w-full border border-gray-300 rounded-lg px-3 py-2
                       text-sm focus:outline-none focus:ring-2
                       focus:ring-green-500" />
        </div>

    </div>

    <div class="flex gap-2 mt-3">
        <button type="submit"
            class="bg-green-700 hover:bg-green-800 text-white text-sm
                   px-5 py-2 rounded-lg transition">
            Filter
        </button>
        <a href="{{ route('system-logs.index') }}"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm
                   px-5 py-2 rounded-lg transition">
            Clear
        </a>
        <div class="flex-1"></div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('system-logs.archived') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-5 py-2.5 text-sm font-semibold text-green-700 transition min-h-[44px] hover:bg-green-100">
                <x-heroicon-o-archive-box class="w-4 h-4" />
                Archived Logs
            </a>
            <form method="POST" action="{{ route('system-logs.archive') }}">
                @csrf
                <button
                    type="button"
                    x-data
                    @click="$dispatch('open-delete-modal', {
                        form: $el.closest('form'),
                        title: 'Archive Old Logs?',
                        message: 'All log entries older than 90 days will be moved to the Archive. Original timestamps, users, activities, modules and other audit details are preserved, and archived logs remain searchable. No farmer, user, intervention or other application data is affected.',
                        confirmLabel: 'Archive Logs',
                        confirmButtonClass: 'bg-green-600 hover:bg-green-700 focus:ring-green-500',
                        iconClass: 'bg-green-100 text-green-600'
                    })"
                    class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition min-h-[44px] cursor-pointer hover:bg-green-800">
                    <x-heroicon-o-archive-box-arrow-down class="w-4 h-4" />
                    Archive Old Logs (90+ days)
                </button>
            </form>
        </div>
    </div>
</form>

{{-- ── TABLE ──────────────────────────────────────── --}}
<div class="bg-white rounded-2xl shadow-xs border border-gray-100 overflow-x-auto max-w-full">
    <table class="w-full text-sm min-w-[700px]">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="px-4 py-3 text-left">#</th>
                <th class="px-4 py-3 text-left">User</th>
                <th class="px-4 py-3 text-left">Activity</th>
                <th class="px-4 py-3 text-left">Module</th>
                <th class="px-4 py-3 text-left">Date</th>
                <th class="px-4 py-3 text-left">Time</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($logs as $log)
            <tr class="hover:bg-green-50 transition">
                <td class="px-4 py-3.5 text-gray-400">
                    {{ $logs->firstItem() + $loop->index }}
                </td>
                <td class="px-4 py-3.5 font-semibold text-gray-900">
                    {{ $log->user->name ?? 'System' }}
                </td>
                <td class="px-4 py-3.5 text-gray-800">
                    <p class="font-medium text-gray-900">{{ $log->action }}</p>
                    @if($log->description && $log->description !== $log->action)
                        <p class="text-xs text-gray-500 mt-0.5">{{ $log->description }}</p>
                    @endif
                </td>
                <td class="px-4 py-3.5">
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                        {{ $log->module }}
                    </span>
                </td>
                <td class="px-4 py-3.5 text-gray-600 text-xs whitespace-nowrap">
                    {{ $log->created_at->format('F d, Y') }}
                </td>
                <td class="px-4 py-3.5 text-gray-600 text-xs whitespace-nowrap">
                    {{ $log->created_at->format('h:i A') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6"
                    class="px-5 py-12 text-center text-gray-400 text-sm">
                    No activity logs found yet.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($logs->hasPages())
    <div class="px-5 py-4 border-t">
        {{ $logs->links() }}
    </div>
    @endif
</div>

<p class="text-xs text-gray-400 mt-3">
    Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}
    of {{ $logs->total() }} log entries
</p>

@endsection