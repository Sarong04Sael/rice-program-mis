@extends('layouts.app')

@section('title', 'Edit Intervention')
@section('header', 'Edit Intervention')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow p-8">

    <form method="POST"
          action="{{ route('interventions.update', $intervention) }}">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            {{-- Farmer --}}
            <div class="md:col-span-2"
                x-data="farmerSearch('{{ old('farmer_id', $intervention->farmer_id) }}',
                                   '{{ $intervention->farmer?->full_name ?? '' }}')">
                <label for="farmer_search"
                    class="block text-sm font-medium text-gray-700 mb-1">
                    Farmer
                </label>

                @if(! $intervention->farmer)
                    <p class="text-2xs text-amber-600 mb-1">
                        No farmer is linked to this historical record. Leave it
                        blank or select a farmer.
                    </p>
                @endif

                <input type="hidden" name="farmer_id" x-model="selectedId" />

                <div class="relative">
                    <input type="text" id="farmer_search"
                        x-model="query"
                        @input="search()"
                        @focus="open = true"
                        @click.outside="open = false"
                        @keydown.escape="open = false"
                        placeholder="Type at least 2 characters to search..."
                        autocomplete="off"
                        class="w-full border border-gray-300 rounded-lg px-4
                               py-2 text-sm focus:outline-none
                               focus:ring-2 focus:ring-green-500" />

                    <template x-if="selectedId">
                        <div class="mt-2 flex items-center justify-between
                                    bg-green-50 border border-green-200
                                    text-green-800 text-sm rounded-lg px-3 py-2">
                            <span x-text="selectedLabel"></span>
                            <button type="button"
                                @click="clear()"
                                class="text-green-700 hover:text-green-900"
                                aria-label="Clear selected farmer">&times;</button>
                        </div>
                    </template>

                    <template x-if="open && results.length">
                        <ul class="absolute z-20 mt-1 w-full bg-white border
                                   border-gray-200 rounded-lg shadow-lg
                                   max-h-64 overflow-y-auto">
                            <template x-for="f in results" :key="f.id">
                                <li>
                                    <button type="button"
                                        @click="select(f)"
                                        class="w-full text-left px-4 py-2
                                               hover:bg-green-50 text-sm">
                                        <span class="font-medium"
                                              x-text="f.name"></span>
                                        <span class="text-xs text-gray-500"
                                              x-show="f.rsbsa_number"
                                               x-text="' - ' + f.rsbsa_number + (f.barangay ? ' (' + f.barangay + ')' : '')"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </template>

                    <template x-if="open && showNoResults">
                        <p class="absolute z-20 mt-1 w-full bg-white border
                                  border-gray-200 rounded-lg shadow-lg px-4 py-2
                                  text-sm text-gray-500">
                            No farmers match your search.
                        </p>
                    </template>
                </div>

                @error('farmer_id')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Agency --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Agency <span class="text-red-500">*</span>
                </label>
                <select name="agency_id"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Agency --</option>
                    @foreach($agencies as $agency)
                    <option value="{{ $agency->id }}"
                        {{ old('agency_id', $intervention->agency_id)
                            == $agency->id ? 'selected' : '' }}>
                        {{ $agency->abbreviation }} - {{ $agency->name }}
                    </option>
                    @endforeach
                </select>
                @error('agency_id')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Type --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Intervention Type <span class="text-red-500">*</span>
                </label>
                <select name="type"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    @foreach(['Seeds','Fertilizer','Machinery','Training']
                             as $t)
                    <option value="{{ $t }}"
                        {{ old('type', $intervention->type) === $t
                            ? 'selected' : '' }}>
                        {{ $t }}
                    </option>
                    @endforeach
                </select>
                @error('type')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Funding Source --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Funding Source <span class="text-red-500">*</span>
                </label>
                <select name="funding_source"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    @php
                    // Provincial is no longer offered as a choice, but records
                    // already using it keep the value so an unchanged edit
                    // never silently rewrites their funding source.
                    $fundingOptions = ['National', 'Local'];
                    if (! in_array($intervention->funding_source, $fundingOptions, true)) {
                        $fundingOptions[] = $intervention->funding_source;
                    }
                @endphp
                @foreach($fundingOptions as $f)
                    <option value="{{ $f }}"
                        {{ old('funding_source',
                            $intervention->funding_source) === $f
                            ? 'selected' : '' }}>
                        {{ $f }}
                    </option>
                    @endforeach
                </select>
                @error('funding_source')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Intervention Item --}}
            @php
                $interventionItems = $interventionItems ?? collect();
                $selectedType = old('type', $intervention->type);
                $selectedItem = old('intervention_item', $intervention->intervention_item);
            @endphp
            <div id="intervention-item-wrapper" style="display: {{ $selectedType ? 'block' : 'none' }};">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Intervention Item <span class="text-red-500">*</span>
                </label>
                <select name="intervention_item" id="intervention_item"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Item --</option>
                    @if($selectedType && $interventionItems->has($selectedType))
                        @foreach($interventionItems[$selectedType] as $item)
                            <option value="{{ $item->name }}"
                                {{ $selectedItem === $item->name ? 'selected' : '' }}>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    @endif
                </select>
                @error('intervention_item')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <script>
                (function() {
                    const typeSelect = document.querySelector('select[name="type"]');
                    const itemWrapper = document.getElementById('intervention-item-wrapper');
                    const itemSelect = document.getElementById('intervention_item');
                    const itemsData = @json($interventionItems ?? []);
                    if (!typeSelect) return;
                    typeSelect.addEventListener('change', function() {
                        const type = this.value;
                        if (!type || !itemsData[type]) {
                            if (itemWrapper) itemWrapper.style.display = 'none';
                            if (itemSelect) {
                                itemSelect.innerHTML = '<option value="">-- Select Item --</option>';
                                itemSelect.value = '';
                            }
                            return;
                        }
                        if (itemWrapper) itemWrapper.style.display = 'block';
                        if (itemSelect) {
                            let html = '<option value="">-- Select Item --</option>';
                            itemsData[type].forEach(function(item) {
                                html += '<option value="' + item.name + '">' + item.name + '</option>';
                            });
                            itemSelect.innerHTML = html;
                            itemSelect.value = '';
                        }
                    });
                })();
            </script>
            {{-- Season --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Season
                </label>
                <input type="text" name="season"
                    value="{{ old('season', $intervention->season) }}"
                    placeholder="e.g. Wet 2024 / Dry 2025"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
            </div>

            {{-- Quantity --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Quantity
                </label>
                <input type="number" name="quantity"
                    value="{{ old('quantity', $intervention->quantity) }}"
                    step="0.01" min="0"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
                @error('quantity')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cropping Season --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Cropping Season <span class="text-red-500">*</span>
                </label>
                <select name="cropping_season" required
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Season --</option>
                    @foreach(['Dry Season','Wet Season','All Seasons'] as $cs)
                    <option value="{{ $cs }}"
                        {{ old('cropping_season', $intervention->cropping_season) === $cs ? 'selected' : '' }}>
                        {{ $cs }}
                    </option>
                    @endforeach
                </select>
                @error('cropping_season')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cropping Year --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Cropping Year <span class="text-red-500">*</span>
                </label>
                <input type="number" name="cropping_year" required min="1900" max="2100" step="1"
                    value="{{ old('cropping_year', $intervention->cropping_year ?? now()->year) }}"
                    placeholder="e.g. 2026"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
                @error('cropping_year')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Distribution Date --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Distribution Date <span class="text-red-500">*</span>
                </label>
                <input type="date" name="distribution_date"
                    value="{{ old('distribution_date',
                        $intervention->distribution_date->format('Y-m-d')) }}"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
                @error('distribution_date')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Description --}}
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Description / Notes
                </label>
                <input type="text" name="description"
                    value="{{ old('description',
                        $intervention->description) }}"
                    class="w-full border border-gray-300 rounded-lg px-4
                           py-2 text-sm focus:outline-none
                           focus:ring-2 focus:ring-green-500" />
            </div>

        </div>

        {{-- Buttons --}}
        <div class="flex gap-3 mt-8">
            <button type="submit"
                class="bg-green-700 hover:bg-green-800 text-white
                       text-sm font-medium px-6 py-2 rounded-lg transition">
                Save Changes
            </button>
            <a href="{{ route('interventions.show', $intervention) }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700
                       text-sm font-medium px-6 py-2 rounded-lg transition">
                Cancel
            </a>
        </div>

    </form>
</div>
@endsection