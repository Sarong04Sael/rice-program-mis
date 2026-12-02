@extends('layouts.app')

@section('title', $complaint->reference_number)
@section('header', 'Complaint Details')

@section('content')
@php
    $terminalOptions = array_values(array_intersect(
        $complaint->allowedTransitions(),
        ['Resolved', 'Referred', 'Closed']
    ));
    $nonTerminalOptions = array_values(array_intersect(
        $complaint->allowedTransitions(),
        ['Pending', 'Under Verification', 'Under Investigation']
    ));
@endphp

<div class="max-w-5xl mx-auto space-y-5">

    {{-- ── COMPLAINT HEADER ──────────────────────────── --}}
    <div class="bg-white rounded-2xl shadow p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="font-mono text-xs text-gray-400">{{ $complaint->reference_number }}</p>
                <h2 class="mt-1 text-xl font-bold text-green-800">
                    {{ $complaint->farmer->full_name ?? $complaint->complainant_name }}
                </h2>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="{{ $complaint->badgeClass() }}">{{ $complaint->status }}</span>
                    <span class="badge badge-neutral" title="{{ $complaint->displayCategory() }}">
                        {{ $complaint->displayCategory() }}
                    </span>
                    @if($complaint->isVerified())
                        <span class="badge badge-primary">Verified Farmer</span>
                    @else
                        <span class="badge badge-warning">Unverified</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('complaints.edit', $complaint) }}"
                    class="text-sm bg-blue-100 text-blue-700 px-4 py-1.5 rounded-lg hover:bg-blue-200 transition">
                    Edit
                </a>
                @if(auth()->user()->isAdmin())
                <form method="POST" action="{{ route('complaints.destroy', $complaint) }}">
                    @csrf
                    @method('DELETE')
                    <button type="button" x-data
                        @click="$dispatch('open-delete-modal', {
                            form: $el.closest('form'),
                            title: 'Archive Complaint?',
                            message: 'This archives the complaint but keeps its investigation history. Continue?'
                        })"
                        class="text-sm bg-red-100 text-red-700 font-semibold px-4 py-1.5 rounded-lg hover:bg-red-200 transition">
                        Archive
                    </button>
                </form>
                @endif
            </div>
        </div>

        {{-- Details grid --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm mt-6">
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Date Filed</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->reported_at?->format('M d, Y h:i A') }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Complainant</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->complainant_name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">RSBSA No.</p>
                <p class="font-medium text-gray-700 mt-0.5 font-mono text-xs">{{ $complaint->complainant_rsbsa_number ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Barangay</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->barangay->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Category</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->displayCategory() }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Contact</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->contact_number ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Reported By</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->reportedBy->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Assigned Staff</p>
                <p class="font-medium text-gray-700 mt-0.5">{{ $complaint->assignedTo->name ?? 'Unassigned' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Assigned At</p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $complaint->investigator_assigned_at?->format('M d, Y h:i A') ?? '—' }}
                </p>
            </div>
        </div>

        <div class="mt-6 border-t pt-4 space-y-3">
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Description</p>
                <p class="mt-1 text-sm text-gray-700 whitespace-pre-line">{{ $complaint->description }}</p>
            </div>
            @if($complaint->remarks)
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Supporting Remarks</p>
                <p class="mt-1 text-sm text-gray-700 whitespace-pre-line">{{ $complaint->remarks }}</p>
            </div>
            @endif
        </div>
    </div>

    {{-- ── VERIFICATION + INTERVENTIONS ──────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Farmer verification --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Farmer Record Verification</h3>

            @if($complaint->farmer)
                <div class="rounded-lg border border-green-200 bg-green-50 px-3 py-2.5">
                    <p class="flex items-center gap-1.5 text-2xs font-bold uppercase tracking-wide text-green-700">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Matched to registered farmer
                    </p>
                    <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-gray-700">
                        <div><dt class="text-2xs text-gray-400">Name</dt>
                            <dd><a href="{{ route('farmers.show', $complaint->farmer) }}" class="text-green-700 hover:underline">{{ $complaint->farmer->full_name }}</a></dd></div>
                        <div><dt class="text-2xs text-gray-400">RSBSA No.</dt><dd class="font-mono">{{ $complaint->farmer->rsbsa_number ?? '—' }}</dd></div>
                        <div><dt class="text-2xs text-gray-400">Barangay</dt><dd>{{ $complaint->farmer->barangay->name ?? '—' }}</dd></div>
                        <div><dt class="text-2xs text-gray-400">Contact</dt><dd>{{ $complaint->farmer->contact_number ?? '—' }}</dd></div>
                    </dl>
                    @if($complaint->verified_at)
                        <p class="mt-2 text-2xs text-gray-500">
                            Verified by {{ $complaint->verifiedBy->name ?? 'staff' }}
                            on {{ $complaint->verified_at->format('M d, Y h:i A') }}.
                        </p>
                    @endif
                </div>
            @else
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5">
                    <p class="text-2xs font-bold uppercase tracking-wide text-amber-700">Unverified complainant</p>
                    <p class="mt-1 text-xs text-gray-600">
                        This complaint was not linked to a registered farmer. Search the registry to verify.
                    </p>
                </div>

                @if(! $complaint->isVerified())
                <form method="POST" action="{{ route('complaints.verify', $complaint) }}"
                    class="mt-4"
                    x-data="{
                        query: '',
                        selectedId: '',
                        selectedLabel: '',
                        results: [],
                        open: false,
                        showNoResults: false,
                        _timer: null,
                        search() {
                            clearTimeout(this._timer);
                            const q = this.query.trim();
                            if (q.length < 2) { this.results = []; this.showNoResults = false; return; }
                            this._timer = setTimeout(async () => {
                                try {
                                    const res = await fetch(`/interventions/farmers/search?q=${encodeURIComponent(q)}`);
                                    const data = await res.json();
                                    this.results = data.results;
                                    this.showNoResults = this.results.length === 0;
                                    this.open = true;
                                } catch (e) { this.results = []; }
                            }, 250);
                        },
                        select(f) { this.selectedId = f.id; this.selectedLabel = f.name; this.query = f.name; this.results = []; this.open = false; }
                    }">
                    @csrf
                    <input type="hidden" name="farmer_id" x-model="selectedId" />
                    <label for="verify_farmer_search" class="block text-xs font-medium text-gray-600 mb-1">
                        Match to registered farmer
                    </label>
                    <div class="relative">
                        <input type="text" id="verify_farmer_search" x-model="query" @input="search()"
                            @focus="open = true" @click.outside="open = false"
                            placeholder="Type at least 2 characters..."
                            autocomplete="off"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                                   focus:outline-none focus:ring-2 focus:ring-green-500" />
                        <template x-if="open && results.length">
                            <ul class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-56 overflow-y-auto">
                                <template x-for="f in results" :key="f.id">
                                    <li>
                                        <button type="button" @click="select(f)" class="w-full text-left px-3 py-2 hover:bg-green-50 text-sm">
                                            <span class="font-medium" x-text="f.name"></span>
                                            <span class="text-xs text-gray-500" x-text="f.rsbsa_number ? ' — ' + f.rsbsa_number : ''"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>

                    <template x-if="selectedId">
                        <p class="mt-2 text-xs text-green-700">Selected: <span x-text="selectedLabel"></span></p>
                    </template>

                    @error('farmer_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                        class="mt-3 bg-green-700 hover:bg-green-800 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                        Verify Complainant
                    </button>
                </form>
                @endif
            @endif
        </div>

        {{-- Intervention history --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Intervention History</h3>

            @if($complaint->farmer && $interventions->isNotEmpty())
                <div class="overflow-x-auto max-w-full">
                    <table class="w-full text-sm min-w-[420px]">
                        <thead>
                            <tr class="text-xs text-gray-500 border-b">
                                <th class="pb-2 text-left">Type</th>
                                <th class="pb-2 text-left">Agency</th>
                                <th class="pb-2 text-left">Funding</th>
                                <th class="pb-2 text-left">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach($interventions as $intervention)
                            <tr class="hover:bg-green-50">
                                <td class="py-2 font-medium text-gray-700">{{ $intervention->type }}</td>
                                <td class="py-2 text-gray-600">{{ $intervention->agency->abbreviation ?? '—' }}</td>
                                <td class="py-2 text-gray-600">{{ $intervention->funding_source }}</td>
                                <td class="py-2 text-gray-500 text-xs">{{ $intervention->distribution_date?->format('M d, Y') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state py-8">
                    <p class="text-sm font-semibold text-gray-700">No intervention history</p>
                    <p class="max-w-xs text-xs text-gray-400">
                        {{ $complaint->farmer
                            ? 'This farmer has no recorded interventions.'
                            : 'Link and verify a registered farmer to view their interventions.' }}
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- ── ASSIGN + ADD UPDATE ───────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Assign investigator --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Case Investigation — Assign Staff</h3>
            <form method="POST" action="{{ route('complaints.assign', $complaint) }}" class="space-y-3">
                @csrf
                <div>
                    <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-1">Investigator</label>
                    <select name="assigned_to" id="assigned_to"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">-- Select Staff --</option>
                        @foreach($staff as $member)
                            <option value="{{ $member->id }}" {{ $complaint->assigned_to == $member->id ? 'selected' : '' }}>
                                {{ $member->name }} ({{ ucfirst($member->role) }})
                            </option>
                        @endforeach
                    </select>
                    @error('assigned_to')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="assign_notes" class="block text-sm font-medium text-gray-700 mb-1">Assignment Notes</label>
                    <input type="text" name="notes" id="assign_notes" value="{{ old('notes') }}"
                        placeholder="Optional"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                </div>
                <button type="submit"
                    class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    {{ $complaint->assigned_to ? 'Reassign' : 'Assign' }}
                </button>
            </form>
        </div>

        {{-- Add investigation update --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Add Investigation Update</h3>
            <form method="POST" action="{{ route('complaints.updates.store', $complaint) }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="update_type" class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                        <select name="type" id="update_type"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="finding" {{ old('type') === 'finding' ? 'selected' : '' }}>Investigation Finding</option>
                            <option value="remark" {{ old('type') === 'remark' ? 'selected' : '' }}>Remark</option>
                            <option value="action" {{ old('type') === 'action' ? 'selected' : '' }}>Action Taken</option>
                        </select>
                    </div>
                    <div>
                        <label for="occurred_at" class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                        <input type="datetime-local" name="occurred_at" id="occurred_at"
                            value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                    </div>
                </div>
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Details <span class="text-red-500">*</span></label>
                    <textarea name="notes" id="notes" rows="3"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                    class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Record Update
                </button>
            </form>
        </div>
    </div>

    {{-- ── STATUS + RESOLUTION ───────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Status change (non-terminal) --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-1">Case Status Tracking</h3>
            <p class="text-xs text-gray-400 mb-4">
                Current status: <span class="font-semibold text-gray-600">{{ $complaint->status }}</span>
            </p>

            @if(!empty($nonTerminalOptions))
                <form method="POST" action="{{ route('complaints.status.update', $complaint) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">New Status</label>
                        <select name="status" id="status"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">-- Select Status --</option>
                            @foreach($nonTerminalOptions as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="status_remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks <span class="text-red-500">*</span></label>
                        <textarea name="remarks" id="status_remarks" rows="2"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('remarks') }}</textarea>
                        @error('remarks')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                        class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                        Update Status
                    </button>
                </form>
            @else
                <p class="text-xs text-gray-400">
                    No further non-terminal transitions are available from the current status.
                </p>
            @endif
        </div>

        {{-- Resolution / referral / closure --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Case Resolution</h3>

            @if(!empty($terminalOptions))
                <form method="POST" action="{{ route('complaints.resolve', $complaint) }}" class="space-y-3"
                    x-data="{ status: '' }">
                    @csrf
                    <div>
                        <label for="resolve_status" class="block text-sm font-medium text-gray-700 mb-1">Outcome</label>
                        <select name="status" id="resolve_status" x-model="status"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">-- Select Outcome --</option>
                            @foreach($terminalOptions as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <template x-if="status === 'Resolved' || status === 'Referred' || status === 'Closed'">
                        <div>
                            <label for="resolution" class="block text-sm font-medium text-gray-700 mb-1">Investigation Findings / Resolution</label>
                            <textarea name="resolution" id="resolution" rows="3"
                                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('resolution') }}</textarea>
                            @error('resolution')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </template>

                    <template x-if="status === 'Resolved'">
                        <div>
                            <label for="resolution_date" class="block text-sm font-medium text-gray-700 mb-1">Resolution Date</label>
                            <input type="date" name="resolution_date" id="resolution_date" value="{{ old('resolution_date') }}"
                                max="{{ now()->toDateString() }}"
                                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                            @error('resolution_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </template>

                    <template x-if="status === 'Referred'">
                        <div class="space-y-3">
                            <div>
                                <label for="referral_destination" class="block text-sm font-medium text-gray-700 mb-1">Referral Destination</label>
                                <input type="text" name="referral_destination" id="referral_destination" value="{{ old('referral_destination') }}"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                                @error('referral_destination')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="referral_reason" class="block text-sm font-medium text-gray-700 mb-1">Referral Reason</label>
                                <textarea name="referral_reason" id="referral_reason" rows="2"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('referral_reason') }}</textarea>
                                @error('referral_reason')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </template>

                    <div>
                        <label for="resolution_remarks" class="block text-sm font-medium text-gray-700 mb-1">Final Remarks</label>
                        <textarea name="resolution_remarks" id="resolution_remarks" rows="2"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('resolution_remarks') }}</textarea>
                    </div>

                    <button type="submit"
                        class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                        Save Resolution
                    </button>
                </form>
            @else
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5">
                    <p class="text-xs text-gray-500">
                        This case is {{ $complaint->status }}. No further resolution transitions are available.
                    </p>
                    @if($complaint->resolution)
                        <p class="mt-2 text-xs text-gray-700 whitespace-pre-line">{{ $complaint->resolution }}</p>
                    @endif
                    @if($complaint->resolution_date)
                        <p class="mt-1 text-2xs text-gray-400">Resolution date: {{ $complaint->resolution_date->format('M d, Y') }}</p>
                    @endif
                    @if($complaint->referral_destination)
                        <p class="mt-1 text-2xs text-gray-400">Referred to: {{ $complaint->referral_destination }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- ── INVESTIGATION TIMELINE ────────────────────── --}}
    <div class="bg-white rounded-2xl shadow p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Investigation Timeline</h3>

        @if($complaint->updates->isEmpty())
            <div class="empty-state py-8">
                <p class="text-sm font-semibold text-gray-700">No case updates yet</p>
                <p class="max-w-xs text-xs text-gray-400">Investigation findings, remarks and status changes will appear here.</p>
            </div>
        @else
            @php
                $dotTone = [
                    'primary' => 'bg-da-600 text-white',
                    'secondary' => 'bg-teal-600 text-white',
                    'warning' => 'bg-amber-500 text-white',
                    'neutral' => 'bg-gray-500 text-white',
                ];
                $badgeTone = [
                    'primary' => 'badge badge-primary',
                    'secondary' => 'badge badge-secondary',
                    'warning' => 'badge badge-warning',
                    'neutral' => 'badge badge-neutral',
                ];
            @endphp
            <ol class="timeline" role="list">
                @foreach($complaint->updates as $update)
                    @php $tone = $update->tone(); @endphp
                    <li class="timeline-item">
                        <span class="timeline-dot {{ $dotTone[$tone] ?? $dotTone['neutral'] }}" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1 pt-0.5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-gray-800">{{ $update->label() }}</p>
                                <span class="{{ $badgeTone[$tone] ?? $badgeTone['neutral'] }} shrink-0">
                                    {{ $update->occurred_at?->format('M d, Y h:i A') }}
                                </span>
                            </div>
                            @if($update->status_from && $update->status_to)
                                <p class="mt-0.5 text-2xs text-gray-500">
                                    {{ $update->status_from }} &rarr; {{ $update->status_to }}
                                </p>
                            @endif
                            @if($update->notes)
                                <p class="mt-0.5 whitespace-pre-line text-2xs text-gray-600">{{ $update->notes }}</p>
                            @endif
                            <p class="mt-0.5 text-2xs text-gray-400">
                                by {{ $update->user->name ?? 'System' }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    <a href="{{ route('complaints.index') }}"
        class="inline-block text-sm text-gray-500 hover:text-green-700 transition">
        &larr; Back to Complaints
    </a>

</div>
@endsection
