@extends('layouts.app')

@section('title', 'Trash — Programs')
@section('header', 'Trash — Programs')

@section('content')

<div class="mb-5 flex flex-wrap items-center gap-2 border-b border-gray-200">
    <a href="{{ route('trash.index', ['type' => 'farmers']) }}"
        class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-gray-600 hover:text-green-800">
        Farmer Records
    </a>
    <a href="{{ route('trash.index', ['type' => 'programs']) }}"
        class="border-b-2 border-green-700 px-4 py-2.5 text-sm font-semibold text-green-800">
        Programs
    </a>
</div>

<div class="mb-5 rounded-2xl border border-amber-100 bg-white p-4 shadow-xs">
    <div class="flex items-start gap-3">
        <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
            </svg>
        </div>
        <div class="min-w-0 flex-1 text-sm text-gray-600 leading-relaxed">
            <p>Trashed programs are hidden from Master Lists. Worksheets, records, beneficiaries, and intervention references are preserved and can be restored.</p>
            <p class="mt-1 text-xs text-gray-500">Permanent deletion is admin-only, requires two confirmations, and runs in a transaction that detaches historical references before removing worksheet data.</p>
        </div>
        <a href="{{ route('programs.index', ['archived' => 1]) }}"
            class="shrink-0 rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-green-800">
            Back to Archived Programs
        </a>
    </div>
</div>

<form method="GET" action="{{ route('trash.index') }}" class="mb-5 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs">
    <input type="hidden" name="type" value="programs">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <input type="text" name="search" value="{{ $search }}"
            placeholder="Search trashed programs by name or description..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 sm:max-w-md" />
        <button type="submit" class="rounded-lg bg-green-700 px-5 py-2 text-sm font-medium text-white transition hover:bg-green-800">Search</button>
        @if($search !== '')
            <a href="{{ route('trash.index', ['type' => 'programs']) }}" class="rounded-lg bg-gray-100 px-5 py-2 text-sm text-gray-700 transition hover:bg-gray-200">Clear</a>
        @endif
    </div>
</form>

<div class="max-w-full overflow-x-auto rounded-2xl border border-gray-100 bg-white shadow-xs">
    <table class="w-full min-w-[980px] text-sm">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="px-5 py-3 text-left">Program</th>
                <th class="px-5 py-3 text-left">Description</th>
                <th class="px-5 py-3 text-center">Worksheets</th>
                <th class="px-5 py-3 text-center">Records</th>
                <th class="px-5 py-3 text-left">Date Deleted</th>
                <th class="px-5 py-3 text-left">Deleted By</th>
                <th class="px-5 py-3 text-center">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($trashedPrograms as $program)
                <tr class="bg-red-50/20 transition hover:bg-red-50/40">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-gray-800">{{ $program->name }}</span>
                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-2xs font-semibold uppercase tracking-wide text-red-700">Trashed</span>
                            @if($program->trashed_from_archived_at)
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-2xs font-semibold uppercase tracking-wide text-gray-600">Was Archived</span>
                            @endif
                        </div>
                    </td>
                    <td class="max-w-[22rem] px-5 py-4 text-gray-600"><span class="line-clamp-2">{{ $program->description ?: '—' }}</span></td>
                    <td class="px-5 py-4 text-center font-medium text-gray-700">{{ number_format($program->worksheets_count ?? 0) }}</td>
                    <td class="px-5 py-4 text-center font-medium text-gray-700">{{ number_format($program->records_count ?? 0) }}</td>
                    <td class="px-5 py-4 text-xs text-gray-600 whitespace-nowrap">{{ $program->deleted_at?->format('M d, Y h:i A') ?: '—' }}</td>
                    <td class="px-5 py-4 text-xs text-gray-600">{{ $program->deletedBy->name ?? '—' }}</td>
                    <td class="px-5 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <form method="POST" action="{{ route('programs.trash.restore', $program->id) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-200">Restore</button>
                            </form>

                            <div x-data="{ open:false, step:1, name:'', confirmChecked:false, expected:@js($program->name), submitForm(){ if(this.step===1){this.step=2;return;} if(this.name!==this.expected || !this.confirmChecked) return; this.$refs.form.submit(); } }" class="relative">
                                <form x-ref="form" method="POST" action="{{ route('programs.trash.force-delete', $program->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="confirm_name" :value="name">
                                    <input type="hidden" name="confirm_delete" :value="confirmChecked ? 1 : ''">
                                    <button type="button" @click="open=true;step=1;name='';confirmChecked=false" class="rounded-lg bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-200">Delete Permanently</button>
                                </form>
                                <div x-show="open" x-cloak style="display:none;" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
                                    <div class="absolute inset-0 bg-gray-900/60" @click="open=false"></div>
                                    <div class="relative w-full max-w-lg rounded-2xl border border-gray-100 bg-white shadow-2xl" @keydown.escape.window="open=false">
                                        <div class="border-b border-gray-100 p-5">
                                            <h3 class="text-base font-bold text-gray-900" x-text="step===1 ? 'Permanently Delete Program?' : 'Final Confirmation Required'"></h3>
                                            <p class="mt-1 text-sm text-gray-600" x-show="step===1">WARNING: This action cannot be undone. The program and its worksheet data will be permanently removed. Historical intervention/master-list references will be detached in a transaction where applicable.</p>
                                            <p class="mt-1 text-sm text-gray-600" x-show="step===2">Type the exact program name and confirm to proceed.</p>
                                        </div>
                                        <div class="space-y-3 p-5" x-show="step===2">
                                            <div class="rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">Program name: <span class="font-semibold">{{ $program->name }}</span></div>
                                            <label class="block"><span class="text-xs font-semibold text-gray-700">Type program name</span><input type="text" x-model="name" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="Enter exact program name"></label>
                                            <label class="flex items-start gap-2 text-xs text-gray-700"><input type="checkbox" x-model="confirmChecked" class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-500"><span>I understand this cannot be undone and related worksheet data will be permanently removed.</span></label>
                                        </div>
                                        <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-4">
                                            <button type="button" @click="open=false" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                                            <button type="button" @click="submitForm()" :class="step===2 && (name!==expected || !confirmChecked) ? 'opacity-50 cursor-not-allowed' : ''" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"><span x-text="step===1 ? 'Continue' : 'Delete Permanently'"></span></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-14 text-center text-sm text-gray-400">{{ $search !== '' ? 'No trashed programs match your search.' : 'The Program Trash is empty.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($trashedPrograms->hasPages())<div class="border-t px-5 py-4">{{ $trashedPrograms->links() }}</div>@endif
</div>

<p class="mt-3 text-xs text-gray-400">Showing {{ $trashedPrograms->firstItem() ?? 0 }}–{{ $trashedPrograms->lastItem() ?? 0 }} of {{ $trashedPrograms->total() }} trashed program(s)</p>
@endsection
