@extends('layouts.app')

@section('title', 'Reports')
@section('header', 'Generate Reports')

@section('content')

@if($errors->any())
<div class="max-w-4xl mx-auto mb-4 rounded-xl border border-red-200
            bg-red-50 px-4 py-3 text-sm text-red-700">
    <ul class="list-disc list-inside space-y-0.5">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">

    {{-- ── FARMER REPORT CARD ───────────────────────── --}}
    <div class="bg-white rounded-2xl shadow-xs border border-gray-100 p-6">
        <div class="flex items-center gap-2 mb-4 pb-3 border-b border-gray-100">
            <div class="p-2 bg-green-50 text-[#0B4619] rounded-xl">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-800">
                Farmer Records Report
            </h3>
        </div>

        <form method="GET" action="{{ route('reports.farmers.preview') }}"
              target="_blank" class="space-y-4">

            {{-- Barangay --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Barangay
                </label>
                <select name="barangay_id"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All Barangays</option>
                    @foreach($barangays as $b)
                    <option value="{{ $b->id }}">
                        Barangay {{ $b->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Sex --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Sex / Gender
                </label>
                <select name="sex"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>

            {{-- Duplicate Status --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Record Status
                </label>
                <select name="duplicate"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All Records</option>
                    <option value="1">Flagged Duplicates Only</option>
                    <option value="0">Clean Records Only</option>
                </select>
            </div>

            {{-- Report Title --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Report Title
                </label>
                <input type="text" name="title"
                    value="{{ old('title', 'RICE PROGRAM BENEFICIARIES') }}"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
            </div>

            {{-- Municipality --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Municipality
                </label>
                <input type="text" name="municipality"
                    value="{{ old('municipality', 'CARMEN') }}"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
            </div>

            {{-- Buttons --}}
            <div class="flex gap-2 pt-2">
                <button type="submit"
                    class="flex-1 bg-blue-50 text-blue-700 text-sm
                           font-medium py-2 px-3 rounded-xl border border-blue-200
                           hover:bg-blue-100 transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Preview
                </button>
                <button type="submit"
                    formaction="{{ route('reports.farmers.xlsx') }}"
                    formtarget="_self"
                    class="flex-1 bg-white border border-[#0B4619] text-[#0B4619] text-sm
                           font-medium py-2 px-3 rounded-xl
                           hover:bg-green-50 transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h1.5C5.496 19.5 6 18.996 6 18.375m-3.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m15-12.75V19.5m0 0v-1.5c0-.621-.504-1.125-1.125-1.125M3.375 5.625c0-.621.504-1.125 1.125-1.125h15c.621 0 1.125.504 1.125 1.125m-17.25 0h.008v.008h-.008V5.625zm0 3h.008v.008h-.008V8.625zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"/>
                    </svg>
                    Export Excel
                </button>
            </div>
        </form>
    </div>

    {{-- ── INTERVENTION REPORT CARD ─────────────────── --}}
    <div class="bg-white rounded-2xl shadow-xs border border-gray-100 p-6">
        <div class="flex items-center gap-2 mb-4 pb-3 border-b border-gray-100">
            <div class="p-2 bg-blue-50 text-blue-600 rounded-xl">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-800">
                Intervention Report
            </h3>
        </div>

        <form method="GET"
              action="{{ route('reports.interventions.preview') }}"
              target="_blank" class="space-y-4">

            {{-- Agency --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Agency
                </label>
                <select name="agency_id"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All Agencies</option>
                    @foreach($agencies as $a)
                    <option value="{{ $a->id }}">
                        {{ $a->abbreviation }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Type --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Intervention Type
                </label>
                <select name="type" id="intervention-type"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All Types</option>
                    @foreach(['Seeds','Fertilizer','Machinery','Training']
                             as $t)
                    <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Intervention Item --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Intervention Item
                </label>
                <select name="intervention_item" id="intervention-item"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All Items</option>
                </select>
            </div>

            <script>
                (function() {
                    const typeSelect = document.getElementById('intervention-type');
                    const itemSelect = document.getElementById('intervention-item');
                    
                    const itemsByType = {
                        'Seeds': ['All Items', 'LP 2096', 'SL19', 'SL8H'],
                        'Fertilizer': ['All Items', 'Complete Fertilizer', 'Urea', 'Potash'],
                        'Machinery': ['All Items', 'Rotary Composter', 'Shredder Machine'],
                        'Training': ['All Items', 'DA Training']
                    };
                    
                    function updateItems() {
                        const type = typeSelect.value;
                        itemSelect.innerHTML = '';
                        
                        if (type === '') {
                            // All Types - show all items or just All Items as default
                            const opt = document.createElement('option');
                            opt.value = '';
                            opt.textContent = 'All Items';
                            itemSelect.appendChild(opt);
                            return;
                        }
                        
                        if (itemsByType[type]) {
                            itemsByType[type].forEach(function(item) {
                                const opt = document.createElement('option');
                                opt.value = (item === 'All Items') ? '' : item;
                                opt.textContent = item;
                                itemSelect.appendChild(opt);
                            });
                        } else {
                            const opt = document.createElement('option');
                            opt.value = '';
                            opt.textContent = 'All Items';
                            itemSelect.appendChild(opt);
                        }
                    }
                    
                    if (typeSelect) {
                        typeSelect.addEventListener('change', function() {
                            updateItems();
                            itemSelect.value = '';
                        });
                    }
                    
                    updateItems();
                })();
            </script>

            {{-- Funding Source --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Funding Source
                </label>
                <select name="funding_source"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All</option>
                    <option value="National">National</option>
                    <option value="Provincial">Provincial</option>
                    <option value="Local">Local</option>
                </select>
            </div>

            {{-- Cropping Season --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Cropping Season
                </label>
                <select name="cropping_season"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">All Seasons</option>
                    <option value="Dry Season">Dry Season</option>
                    <option value="Wet Season">Wet Season</option>
                    <option value="All Seasons">All Seasons</option>
                </select>
            </div>

            {{-- Cropping Year --}}
            <div>
                <label class="block text-xs font-medium
                              text-gray-600 mb-1">
                    Cropping Year
                </label>
                <input type="number" name="cropping_year" min="1900" max="2100" step="1"
                    placeholder="e.g. 2026"
                    class="w-full border border-gray-300 rounded-lg
                           px-3 py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
            </div>

            {{-- Date Range --}}
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium
                                  text-gray-600 mb-1">
                        From
                    </label>
                    <input type="date" name="date_from"
                        class="w-full border border-gray-300 rounded-lg
                               px-3 py-2 text-sm focus:outline-none
                               focus:ring-2 focus:ring-green-500" />
                </div>
                <div>
                    <label class="block text-xs font-medium
                                  text-gray-600 mb-1">
                        To
                    </label>
                    <input type="date" name="date_to"
                        class="w-full border border-gray-300 rounded-lg
                               px-3 py-2 text-sm focus:outline-none
                               focus:ring-2 focus:ring-green-500" />
                </div>
            </div>

            {{-- Buttons --}}
            <div class="flex gap-2 pt-2">
                <button type="submit"
                    class="flex-1 bg-blue-50 text-blue-700 text-sm
                           font-medium py-2 px-3 rounded-xl border border-blue-200
                           hover:bg-blue-100 transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Preview
                </button>
                <button type="submit"
                    formaction="{{ route('reports.interventions.pdf') }}"
                    formtarget="_self"
                    class="flex-1 bg-[#0B4619] text-white text-sm
                           font-medium py-2 px-3 rounded-xl
                           hover:bg-green-800 transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                    </svg>
                    Export PDF
                </button>
            </div>
        </form>
    </div>

</div>

@endsection