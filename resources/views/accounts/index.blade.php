@extends('layouts.app')

@section('title', 'Manage Accounts')
@section('header', 'Manage Accounts')

@section('content')

{{-- ── TOOLBAR ────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center
            justify-between gap-3 mb-6">

    {{-- Search --}}
    <form method="GET" action="{{ route('accounts.index') }}"
          class="flex gap-2 w-full md:w-auto">
        <input type="text" name="search" value="{{ $search }}"
            placeholder="Search name or email..."
            class="border border-gray-300 rounded-lg px-4 py-2
                   text-sm w-full md:w-72
                   focus:outline-none focus:ring-2 focus:ring-green-500" />
        <button type="submit"
            class="bg-green-700 text-white text-sm px-4 py-2
                   rounded-lg hover:bg-green-800 transition">
            Search
        </button>
        @if($search)
        <a href="{{ route('accounts.index') }}"
            class="bg-gray-200 text-gray-700 text-sm px-4 py-2
                   rounded-lg hover:bg-gray-300 transition">
            Clear
        </a>
        @endif
    </form>

    {{-- Add Button --}}
    <a href="{{ route('accounts.create') }}"
        class="bg-green-700 hover:bg-green-800 text-white text-sm
               font-medium px-5 py-2 rounded-lg transition text-center">
        + Add Account
    </a>

</div>

{{-- ── TABLE ──────────────────────────────────────── --}}
<div class="bg-white rounded-2xl shadow-xs border border-gray-100 overflow-x-auto max-w-full">
    <table class="w-full text-sm min-w-[768px]">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="px-5 py-3 text-left">#</th>
                <th class="px-5 py-3 text-left">Name</th>
                <th class="px-5 py-3 text-left">Email</th>
                <th class="px-5 py-3 text-left">Role</th>
                <th class="px-5 py-3 text-left">Agency</th>
                <th class="px-5 py-3 text-left">Created</th>
                <th class="px-5 py-3 text-center">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($accounts as $account)
            <tr class="hover:bg-green-50 transition">
                <td class="px-5 py-3 text-gray-400">
                    {{ $loop->iteration }}
                </td>
                <td class="px-5 py-3 font-medium text-gray-800">
                    {{ $account->name }}
                    @if($account->id === auth()->id())
                        <span class="text-xs text-green-600">(You)</span>
                    @endif
                </td>
                <td class="px-5 py-3 text-gray-600">
                    {{ $account->email }}
                </td>
                <td class="px-5 py-3">
                    <span class="px-2 py-1 rounded-full text-xs font-medium
                        {{ $account->isAdmin() ? 'badge-admin' : 'badge-staff' }}">
                        {{ strtoupper($account->role) }}
                    </span>
                </td>
                <td class="px-5 py-3 text-gray-600">
                    {{ $account->agency->abbreviation ?? '—' }}
                </td>
                <td class="px-5 py-3 text-gray-400 text-xs">
                    {{ $account->created_at->format('M d, Y') }}
                </td>
                <td class="px-5 py-3 text-center">
                    <div class="flex items-center justify-center gap-2">

                        {{-- Edit --}}
                        <a href="{{ route('accounts.edit', $account) }}"
                            class="text-xs bg-blue-100 text-blue-700 px-3 py-1
                                   rounded-lg hover:bg-blue-200 transition">
                            Edit
                        </a>

                        {{-- Delete --}}
                        @if($account->id !== auth()->id())
                        <form method="POST" action="{{ route('accounts.destroy', $account) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="button"
                                x-data
                                @click="$dispatch('open-delete-modal', {
                                    form: $el.closest('form'),
                                    title: 'Delete User Account?',
                                    message: 'This action cannot be undone. Are you sure you want to permanently delete this user account?'
                                })"
                                class="text-xs bg-red-100 text-red-700 font-semibold px-3 py-1.5 min-h-[36px] rounded-lg hover:bg-red-200 focus:ring-2 focus:ring-red-400 transition cursor-pointer">
                                Remove
                            </button>
                        </form>
                        @endif

                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7"
                    class="px-5 py-10 text-center text-gray-400 text-sm">
                    No user accounts found yet.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Pagination --}}
    @if($accounts->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">
        {{ $accounts->links() }}
    </div>
    @endif
</div>

@endsection