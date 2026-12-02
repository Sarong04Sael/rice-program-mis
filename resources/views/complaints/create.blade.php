@extends('layouts.app')

@section('title', 'Register Complaint')
@section('header', 'Register Farmer Complaint')

@php
    // Rebuild the server-sent form state so a failed submission restores the
    // exact mode (registered farmer / manual entry) and values the user chose.
    $initFarmer = old('farmer_id', $selectedFarmer?->id);
    $initMode = $initFarmer ? 'farmer'
        : (old('complainant_name') ? 'manual'
            : (request()->has('manual') ? 'manual' : ''));

    $formState = [
        'searchUrl' => route('interventions.farmers.search'),
        'lookupUrl' => route('complaints.farmer-lookup'),
        'mode' => $initMode,
        'farmerId' => $initFarmer ? (int) $initFarmer : null,
        'farmerName' => $initFarmer ? ($selectedFarmer?->full_name ?? '') : '',
        'complainantName' => $initMode === 'farmer'
            ? ($selectedFarmer?->full_name ?? '')
            : (string) old('complainant_name', ''),
        'complainantRsbsa' => $initMode === 'farmer'
            ? ($selectedFarmer?->rsbsa_number ?? '')
            : (string) old('complainant_rsbsa_number', ''),
        'barangayId' => old('barangay_id', $selectedFarmer?->barangay_id),
        'contactNumber' => (string) old('contact_number', ''),
        'category' => (string) old('category', ''),
        'otherCategory' => (string) old('category_other', ''),
    ];
@endphp

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-2xl shadow p-6 sm:p-8">

    <form method="POST" action="{{ route('complaints.store') }}"
        x-data="complaintForm({{ Illuminate\Support\Js::from($formState) }})"
        novalidate>
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            {{-- Farmer selection (registered farmer) --}}
            <div class="md:col-span-2">
                <label for="farmer_search"
                    class="block text-sm font-medium text-gray-700 mb-1">
                    Select Registered Farmer <span class="text-red-500">*</span>
                </label>

                {{-- Selected farmer's DB id is the authoritative relationship. --}}
                <input type="hidden" name="farmer_id" x-model="selectedId" />

                <div class="relative" @click.outside="open = false">
                    <input type="text" id="farmer_search"
                        x-model="query"
                        @input="search()"
                        @focus="open = true"
                        @keydown.escape="open = false; activeIndex = -1"
                        @keydown.down.prevent="moveActive(1)"
                        @keydown.up.prevent="moveActive(-1)"
                        @keydown.enter="handleEnter($event)"
                        role="combobox"
                        aria-expanded="open"
                        aria-autocomplete="list"
                        aria-controls="farmer-listbox"
                        :aria-activedescendant="activeDescendant"
                        aria-label="Select registered farmer"
                        placeholder="Search by farmer name or RSBSA number..."
                        autocomplete="off"
                        class="w-full border border-gray-300 rounded-lg px-4
                               py-2 text-sm focus:outline-none
                               focus:ring-2 focus:ring-green-500" />

                    {{-- Selected registered farmer --}}
                    <template x-if="inFarmerMode">
                        <div class="mt-2 flex items-center justify-between gap-2
                                    bg-green-50 border border-green-200
                                    text-green-800 text-sm rounded-lg px-3 py-2">
                            <span class="min-w-0 truncate">
                                <span class="font-medium" x-text="selectedLabel"></span>
                                <span class="text-green-700/80"
                                      x-show="selectedRsbsa"
                                      x-text="selectedRsbsa ? ' — ' + selectedRsbsa : ''"></span>
                            </span>
                            <button type="button" @click="clearSelection()"
                                class="shrink-0 text-green-700 hover:text-green-900"
                                aria-label="Clear selected farmer">✕</button>
                        </div>
                    </template>

                    {{-- No-results hint --}}
                    <template x-if="open && showNoResults && !loading">
                        <p class="mt-1 text-xs text-gray-500">
                            No registered farmer matches
                            “<span x-text="query" class="font-medium"></span>”.
                        </p>
                    </template>

                    {{-- Results listbox (registered farmers) --}}
                    <ul id="farmer-listbox" role="listbox" x-show="open && results.length"
                        x-transition x-cloak
                        class="mt-1 w-full bg-white border
                               border-gray-200 rounded-lg shadow-lg
                               max-h-72 overflow-y-auto divide-y divide-gray-100">

                        <template x-for="(f, i) in results" :key="f.id">
                            <li role="option"
                                :id="'farmer-option-' + f.id"
                                :aria-selected="activeIndex === i"
                                @mouseenter="activeIndex = i"
                                @click="selectFarmer(f)"
                                class="cursor-pointer select-none">
                                <div class="px-4 py-2 text-sm"
                                     :class="activeIndex === i ? 'bg-green-50' : ''">
                                    <span class="font-medium text-gray-800" x-text="f.name"></span>
                                    <span class="block text-xs text-gray-500">
                                        <span x-text="f.rsbsa_number ? 'RSBSA: ' + f.rsbsa_number : 'No RSBSA on record'"></span>
                                        <span x-show="f.barangay" x-text="' — ' + f.barangay"></span>
                                    </span>
                                </div>
                            </li>
                        </template>
                    </ul>
                </div>

                <template x-if="open && !inFarmerMode && query.trim().length < 2">
                    <p class="mt-1 text-xs text-gray-400">
                        Type at least 2 characters to search the farmer registry.
                    </p>
                </template>

                @error('farmer_id')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Complainant name --}}
            <div class="md:col-span-2 sm:col-span-1">
                <label for="complainant_name" class="block text-sm font-medium text-gray-700 mb-1">
                    Complainant Name
                    <span class="text-red-500" x-show="inManualMode">*</span>
                </label>
                <input type="text" id="complainant_name" name="complainant_name"
                    x-model="complainantName"
                    :disabled="inFarmerMode"
                    :readonly="inFarmerMode"
                    :placeholder="inFarmerMode ? 'Auto-filled from the registered farmer' : 'Enter the complainant\u2019s full name'"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500
                           disabled:bg-gray-100 disabled:text-gray-500" />
                <p class="text-xs text-gray-400 mt-1" x-show="inFarmerMode">
                    Copied from the selected farmer's record and locked to it.
                </p>
                @error('complainant_name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- RSBSA --}}
            <div class="md:col-span-2 sm:col-span-1">
                <label for="complainant_rsbsa_number" class="block text-sm font-medium text-gray-700 mb-1">
                    RSBSA No.
                </label>
                <input type="text" id="complainant_rsbsa_number" name="complainant_rsbsa_number"
                    x-model="complainantRsbsa"
                    :disabled="inFarmerMode"
                    :readonly="inFarmerMode"
                    :placeholder="inFarmerMode ? 'Auto-filled from the registered farmer' : 'e.g. 07-0001-000001 (optional)'"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500
                           disabled:bg-gray-100 disabled:text-gray-500" />
                <p class="text-xs text-gray-400 mt-1" x-show="inManualMode">
                    Optional if the complainant has no RSBSA on record.
                </p>
                @error('complainant_rsbsa_number')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Barangay --}}
            <div>
                <label for="barangay_id" class="block text-sm font-medium text-gray-700 mb-1">
                    Barangay
                </label>
                <select id="barangay_id" name="barangay_id" x-model="barangayId"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Barangay --</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
                @error('barangay_id')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Contact --}}
            <div>
                <label for="contact_number" class="block text-sm font-medium text-gray-700 mb-1">
                    Contact Number
                </label>
                <input type="text" id="contact_number" name="contact_number"
                    x-model="contactNumber"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('contact_number')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Category --}}
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">
                    Complaint Category <span class="text-red-500">*</span>
                </label>
                <select id="category" name="category" x-model="category"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Category --</option>
                    @foreach(\App\Models\Complaint::CATEGORIES as $c)
                        <option value="{{ $c }}">{{ $c }}</option>
                    @endforeach
                </select>
                @error('category')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Specify other category (only for Others) --}}
            <div x-show="category === 'Others'" x-cloak x-transition>
                <label for="category_other" class="block text-sm font-medium text-gray-700 mb-1">
                    Specify Other Category <span class="text-red-500">*</span>
                </label>
                <input type="text" id="category_other" name="category_other"
                    x-model="otherCategory"
                    placeholder="e.g. Pest Control, Post-Harvest Services"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('category_other')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Reported at --}}
            <div>
                <label for="reported_at" class="block text-sm font-medium text-gray-700 mb-1">
                    Date &amp; Time Reported <span class="text-red-500">*</span>
                </label>
                <input type="datetime-local" id="reported_at" name="reported_at"
                    value="{{ old('reported_at', now()->format('Y-m-d\TH:i')) }}"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('reported_at')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Assigned staff --}}
            <div>
                <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-1">
                    Assigned Staff
                </label>
                <select id="assigned_to" name="assigned_to"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Unassigned --</option>
                    @foreach($staff as $member)
                        <option value="{{ $member->id }}" {{ old('assigned_to') == $member->id ? 'selected' : '' }}>
                            {{ $member->name }} ({{ ucfirst($member->role) }})
                        </option>
                    @endforeach
                </select>
                @error('assigned_to')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Initial status --}}
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">
                    Initial Case Status <span class="text-red-500">*</span>
                </label>
                <select id="status" name="status"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">
                    @foreach(['Pending','Under Verification','Under Investigation'] as $s)
                        <option value="{{ $s }}" {{ old('status', 'Pending') === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
                @error('status')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Description --}}
            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                    Complaint Description <span class="text-red-500">*</span>
                </label>
                <textarea id="description" name="description" rows="4"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Remarks --}}
            <div class="md:col-span-2">
                <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">
                    Supporting Remarks
                </label>
                <textarea id="remarks" name="remarks" rows="2"
                    placeholder="Optional additional details..."
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('remarks') }}</textarea>
                @error('remarks')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Verification + intervention history preview --}}
            <div class="md:col-span-2" x-show="inFarmerMode" x-cloak>
                <div x-show="loadingLookup" class="text-xs text-gray-400 mb-2">
                    Verifying farmer record...
                </div>

                <template x-if="lookup && lookup.found">
                    <div class="space-y-3">
                        <div class="rounded-lg border border-green-200 bg-green-50 px-3 py-2.5">
                            <p class="flex items-center gap-1.5 text-2xs font-bold uppercase tracking-wide text-green-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Verified against farmer registry
                            </p>
                            <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-gray-700 sm:grid-cols-3">
                                <div><dt class="text-2xs text-gray-400">RSBSA No.</dt><dd class="font-mono" x-text="lookup.farmer.rsbsa_number || '—'"></dd></div>
                                <div><dt class="text-2xs text-gray-400">Barangay</dt><dd x-text="lookup.farmer.barangay || '—'"></dd></div>
                                <div><dt class="text-2xs text-gray-400">Contact</dt><dd x-text="lookup.farmer.contact_number || '—'"></dd></div>
                            </dl>
                        </div>

                        <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5">
                            <p class="text-2xs font-bold uppercase tracking-wide text-gray-500">
                                Intervention History
                                (<span x-text="lookup.interventions.total"></span>)
                            </p>
                            <template x-if="lookup.interventions.total === 0">
                                <p class="mt-1 text-xs text-gray-400">No intervention history recorded for this farmer.</p>
                            </template>
                            <ul class="mt-2 space-y-1" x-show="lookup.interventions.total > 0">
                                <template x-for="(i, idx) in lookup.interventions.items" :key="idx">
                                    <li class="flex flex-wrap items-center gap-x-2 text-xs text-gray-600">
                                        <span class="font-semibold text-gray-800" x-text="i.type"></span>
                                        <span>·</span><span x-text="i.agency"></span>
                                        <span>·</span><span x-text="i.funding_source"></span>
                                        <span>·</span><span class="text-gray-400" x-text="i.distribution_date || '—'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>

        </div>

        <div class="flex gap-3 mt-8">
            <button type="submit"
                class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium
                       px-6 py-2 rounded-lg transition">
                Save Complaint
            </button>
            <a href="{{ route('complaints.index') }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium
                       px-6 py-2 rounded-lg transition">
                Cancel
            </a>
        </div>

    </form>
</div>

<script>
function complaintForm(init = {}) {
    return {
        // Farmer selection
        mode: init.mode || '',
        query: init.farmerName || '',
        selectedId: init.farmerId || '',
        selectedLabel: init.farmerName || '',
        selectedRsbsa: '',
        results: [],
        open: false,
        showNoResults: false,
        loading: false,
        loadingLookup: false,
        activeIndex: -1,
        lookup: null,
        _timer: null,

        // Complaint fields
        complainantName: init.complainantName || '',
        complainantRsbsa: init.complainantRsbsa || '',
        barangayId: init.barangayId || '',
        contactNumber: init.contactNumber || '',
        category: init.category || '',
        otherCategory: init.otherCategory || '',

        // URL helpers (server-rendered so subdirectory deployments work)
        searchUrl: init.searchUrl || '',
        lookupUrl: init.lookupUrl || '',

        get inFarmerMode() { return this.mode === 'farmer'; },
        get inManualMode() { return this.mode === 'manual'; },

        get activeDescendant() {
            if (!this.open) return '';
            if (this.activeIndex >= 0 && this.activeIndex < this.results.length) {
                return 'farmer-option-' + this.results[this.activeIndex].id;
            }
            return '';
        },

        init() {
            if (this.selectedId && this.mode === 'farmer') {
                this.fetchDetails(this.selectedId);
            }
        },

        async search() {
            clearTimeout(this._timer);
            const q = this.query.trim();
            if (q.length < 2) {
                this.results = [];
                this.showNoResults = false;
                this.activeIndex = -1;
                return;
            }
            this._timer = setTimeout(async () => {
                try {
                    this.loading = true;
                    const res = await fetch(
                        this.searchUrl + '?q=' + encodeURIComponent(q)
                    );
                    const data = await res.json();
                    this.results = data.results;
                    this.showNoResults = this.results.length === 0;
                    this.activeIndex = this.showNoResults ? -1 : 0;
                    this.open = true;
                } catch (e) {
                    this.results = [];
                    this.showNoResults = false;
                } finally {
                    this.loading = false;
                }
            }, 250);
        },

        selectFarmer(f) {
            this.mode = 'farmer';
            this.selectedId = f.id;
            this.selectedLabel = f.name;
            this.selectedRsbsa = f.rsbsa_number || '';
            this.query = f.name;
            this.results = [];
            this.showNoResults = false;
            this.activeIndex = -1;
            this.open = false;

            // Auto-fill the complainant identity from the farmer record.
            this.complainantName = f.name;
            this.complainantRsbsa = f.rsbsa_number || '';
            this.fetchDetails(f.id);
        },

        selectManual() {
            this.mode = 'manual';
            this.selectedId = '';
            this.selectedLabel = '';
            this.selectedRsbsa = '';
            this.query = '';
            this.results = [];
            this.showNoResults = false;
            this.activeIndex = -1;
            this.open = false;
            this.lookup = null;
            // Preserve any manually entered complainant details.
        },

        clearSelection() {
            // Preserve any manually entered complainant details for manual/blank entry.
            const keepName = this.inFarmerMode ? '' : this.complainantName;
            const keepRsbsa = this.inFarmerMode ? '' : this.complainantRsbsa;

            this.mode = this.inFarmerMode ? '' : this.mode;
            this.selectedId = '';
            this.selectedLabel = '';
            this.selectedRsbsa = '';
            this.query = '';
            this.results = [];
            this.showNoResults = false;
            this.activeIndex = -1;
            this.open = false;
            this.lookup = null;

            this.complainantName = keepName;
            this.complainantRsbsa = keepRsbsa;
        },

        moveActive(delta) {
            if (!this.open || !this.results.length) return;
            const total = this.results.length;
            let next = this.activeIndex + delta;
            if (next < 0) next = total - 1;
            if (next >= total) next = 0;
            this.activeIndex = next;
        },

        handleEnter(e) {
            // Only intercept Enter while the listbox is open — otherwise the
            // form submits natively.
            if (!this.open) return;

            e.preventDefault();
            this.commitFromKeyboard();
        },

        commitFromKeyboard() {
            if (!this.open) return;
            if (this.activeIndex >= 0 && this.activeIndex < this.results.length) {
                this.selectFarmer(this.results[this.activeIndex]);
            } else {
                this.open = false;
            }
        },

        async fetchDetails(id) {
            if (!id) return;
            this.loadingLookup = true;
            try {
                const res = await fetch(
                    this.lookupUrl + '?farmer_id=' + encodeURIComponent(id)
                );
                this.lookup = res.ok ? await res.json() : null;
                if (this.lookup && this.lookup.found) {
                    // Keep the selected farmer as the source of truth.
                    const f = this.lookup.farmer;
                    this.complainantName = f.name;
                    this.complainantRsbsa = f.rsbsa_number || '';
                    this.selectedRsbsa = f.rsbsa_number || '';
                    if (f.barangay_id && !this.barangayId) this.barangayId = f.barangay_id;
                    if (f.contact_number && !this.contactNumber) this.contactNumber = f.contact_number;
                }
            } catch (e) {
                this.lookup = null;
            } finally {
                this.loadingLookup = false;
            }
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('complaintForm', complaintForm);
});
</script>
@endsection