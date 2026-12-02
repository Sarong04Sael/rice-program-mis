@extends('layouts.app')

@section('title', 'Add Intervention')
@section('header', 'Add Intervention')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow p-8">

    <form method="POST" action="{{ route('interventions.store') }}">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            {{-- Farmer --}}
            <div class="md:col-span-2"
                x-data="farmerSearch('{{ old('farmer_id', $selectedFarmer?->id) }}',
                                   '{{ $selectedFarmer?->full_name }}')">
                <label for="farmer_search"
                    class="block text-sm font-medium text-gray-700 mb-1">
                    Farmer <span class="text-red-500">*</span>
                </label>

                <input type="hidden" name="farmer_id" x-model="selectedId" />

                <div class="relative">
                    <input type="text" id="farmer_search"
                        x-model="query"
                        @input="search()"
                        @focus="open = true"
                        @click.outside="open = false"
                        @keydown.escape="open = false"
                        placeholder="Search farmer..."
                        autocomplete="off"
                        x-ref="input"
                        class="h-11 w-full rounded-lg border border-gray-300 px-4
                               text-sm focus:outline-none
                               focus:ring-2 focus:ring-green-500"
                        {!! $selectedFarmer ? '' : 'required' !!} />

                    <template x-if="selectedId">
                        <div class="mt-2 flex items-center justify-between
                                    rounded-lg border border-green-200 bg-green-50
                                    px-3 py-2 text-sm text-green-800">
                            <span x-text="selectedLabel"></span>
                            <button type="button"
                                @click="clear()"
                                class="text-green-700 hover:text-green-900"
                                aria-label="Clear selected farmer">&times;</button>
                        </div>
                    </template>

                    <template x-if="open && results.length">
                        <ul class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto
                                   rounded-lg border border-gray-200 bg-white shadow-lg">
                            <template x-for="f in results" :key="f.id">
                                <li>
                                    <button type="button"
                                        @click="select(f)"
                                        class="w-full px-4 py-2 text-left text-sm
                                               hover:bg-green-50">
                                        <span class="font-medium" x-text="f.name"></span>
                                        <span class="text-xs text-gray-500"
                                              x-show="f.rsbsa_number"
                                              x-text="' - ' + f.rsbsa_number + (f.barangay ? ' (' + f.barangay + ')' : '')"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </template>

                    <template x-if="open && showNoResults">
                        <p class="absolute z-20 mt-1 w-full rounded-lg border
                                  border-gray-200 bg-white px-4 py-2 text-sm text-gray-500 shadow-lg">
                            No farmers match your search.
                        </p>
                    </template>
                </div>

                @error('farmer_id')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Agency --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Agency <span class="text-red-500">*</span>
                </label>
                <select name="agency_id"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Agency --</option>
                    @foreach($agencies as $agency)
                    <option value="{{ $agency->id }}" {{ old('agency_id') == $agency->id ? 'selected' : '' }}>
                        {{ $agency->abbreviation }} - {{ $agency->name }}
                    </option>
                    @endforeach
                </select>
                @error('agency_id')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Type --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Intervention Type <span class="text-red-500">*</span>
                </label>
                <select name="type"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Type --</option>
                    @foreach(['Seeds','Fertilizer','Machinery','Training'] as $t)
                    <option value="{{ $t }}" {{ old('type') === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
                @error('type')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Funding Source --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Funding Source <span class="text-red-500">*</span>
                </label>
                <select name="funding_source"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Source --</option>
                    <option value="National" {{ old('funding_source') === 'National' ? 'selected' : '' }}>National</option>
                    <option value="Local" {{ old('funding_source') === 'Local' ? 'selected' : '' }}>Local</option>
                </select>
                @error('funding_source')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Intervention Item --}}
            @php
                $interventionItems = $interventionItems ?? collect();
                $selectedType = old('type');
            @endphp
            <div id="intervention-item-wrapper" @if(! $selectedType) style="display:none" @endif>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Intervention Item <span class="text-red-500">*</span>
                </label>
                <select name="intervention_item" id="intervention_item"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Item --</option>
                    @if($selectedType && $interventionItems->has($selectedType))
                        @foreach($interventionItems[$selectedType] as $item)
                            <option value="{{ $item->name }}" {{ old('intervention_item') === $item->name ? 'selected' : '' }}>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    @endif
                </select>
                @error('intervention_item')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <script>
                (function() {
                    const typeSelect = document.querySelector('select[name="type"]');
                    const itemWrapper = document.getElementById('intervention-item-wrapper');
                    const itemSelect = document.getElementById('intervention_item');
                    const itemsData = {!! json_encode($interventionItems ?? []) !!};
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

            {{-- Quantity --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Quantity</label>
                <input type="number" name="quantity" step="0.01" min="0"
                    value="{{ old('quantity') }}"
                    placeholder="e.g. 50"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('quantity')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cropping Season --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Cropping Season <span class="text-red-500">*</span>
                </label>
                <select name="cropping_season" required
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Season --</option>
                    @foreach(['Dry Season','Wet Season','All Seasons'] as $cs)
                    <option value="{{ $cs }}" {{ old('cropping_season') === $cs ? 'selected' : '' }}>{{ $cs }}</option>
                    @endforeach
                </select>
                @error('cropping_season')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cropping Year --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Cropping Year <span class="text-red-500">*</span>
                </label>
                <input type="number" name="cropping_year" required min="1900" max="2100" step="1"
                    value="{{ old('cropping_year', now()->year) }}"
                    placeholder="e.g. 2026"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('cropping_year')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Distribution Date --}}
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Distribution Date <span class="text-red-500">*</span>
                </label>
                <input type="date" name="distribution_date"
                    value="{{ old('distribution_date') }}"
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('distribution_date')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Description --}}
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-medium text-gray-700">Description / Notes</label>
                <input type="text" name="description"
                    value="{{ old('description') }}"
                    placeholder="e.g. 10 bags inbred seeds, 2 sacks urea..."
                    class="h-11 w-full rounded-lg border border-gray-300 px-4 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('description')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- Buttons --}}
        <div class="mt-6 flex gap-3">
            <button type="submit"
                class="inline-flex h-11 items-center rounded-lg bg-green-700 px-6 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600/30">
                Save Intervention
            </button>
            <a href="{{ route('interventions.index') }}"
                class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-6 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                Cancel
            </a>
        </div>

    </form>
</div>
@endsection