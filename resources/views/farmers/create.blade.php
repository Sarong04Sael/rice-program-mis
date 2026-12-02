@extends('layouts.app')

@section('title', 'Add Farmer')
@section('header', 'Add Farmer Record')

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">

    {{-- Header Banner matching Excel Masterlist --}}
    <div class="mb-6 pb-4 border-b border-gray-100">
        <h2 class="text-lg font-bold text-gray-800">Add New Farmer Record</h2>
        <p class="text-xs text-gray-500 mt-0.5">
            Structured to match the official Carmen RSBSA Masterlist format.
        </p>
    </div>

    <form method="POST" action="{{ route('farmers.store') }}">
        @csrf

        {{-- Section: Masterlist Ordered Fields (1 to 9) --}}
        <div class="space-y-5">

            {{-- 1, 2, 3: First Name, Middle Name, Last Name --}}
            <div>
                <span class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">
                    Farmer Name
                </span>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    {{-- 1. First Name --}}
                    <div>
                        <label for="first_name" class="block text-xs font-medium text-gray-700 mb-1">
                            1. First Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="first_name" name="first_name"
                            value="{{ old('first_name') }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm uppercase
                                   focus:outline-none focus:ring-2 focus:ring-green-500"
                            placeholder=""
                            required />
                        @error('first_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- 2. Middle Name --}}
                    <div>
                        <label for="middle_name" class="block text-xs font-medium text-gray-700 mb-1">
                            2. Middle Name
                        </label>
                        <input type="text" id="middle_name" name="middle_name"
                            value="{{ old('middle_name') }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm uppercase
                                   focus:outline-none focus:ring-2 focus:ring-green-500"
                            placeholder="" />
                        @error('middle_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- 3. Last Name --}}
                    <div>
                        <label for="last_name" class="block text-xs font-medium text-gray-700 mb-1">
                            3. Last Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="last_name" name="last_name"
                            value="{{ old('last_name') }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm uppercase
                                   focus:outline-none focus:ring-2 focus:ring-green-500"
                            placeholder=""
                            required />
                        @error('last_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- 4. RSBSA Number / System-generated RSBSA Number --}}
            <div>
                <div class="mb-1">
                    <label for="rsbsa_number" class="block text-xs font-medium text-gray-700">
                        4. RSBSA Number / System-generated RSBSA Number
                    </label>
                </div>
                <input type="text" id="rsbsa_number" name="rsbsa_number"
                    value="{{ old('rsbsa_number') }}"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono
                           focus:outline-none focus:ring-2 focus:ring-green-500"
                    placeholder="07-12-12-007-000000" />
                @error('rsbsa_number')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- 5 & 6: Farmer Address and Farm Address --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                {{-- 5. Farmer Address --}}
                <div>
                    <label for="barangay_id" class="block text-xs font-medium text-gray-700 mb-1">
                        5. Farmer Address <span class="text-red-500">*</span>
                    </label>
                    <select name="barangay_id" id="barangay_id"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:outline-none focus:ring-2 focus:ring-green-500"
                        required>
                        <option value="">-- Select Farmer Address (Barangay) --</option>
                        @foreach($barangays as $b)
                        <option value="{{ $b->id }}"
                            {{ old('barangay_id') == $b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('barangay_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 6. Farm Address --}}
                <div>
                    <label for="farm_location" class="block text-xs font-medium text-gray-700 mb-1">
                        6. Farm Address
                    </label>
                    <input type="text" id="farm_location" name="farm_location"
                        value="{{ old('farm_location') }}"
                        list="barangay-suggestions"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm uppercase
                               focus:outline-none focus:ring-2 focus:ring-green-500"
                        placeholder="" />
                    <datalist id="barangay-suggestions">
                        @foreach($barangays as $b)
                        <option value="{{ $b->name }}"></option>
                        @endforeach
                    </datalist>
                    @error('farm_location')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- 7 & 8: Birthdate and Farm Area --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                {{-- 7. Birthdate --}}
                <div>
                    <label for="birthdate" class="block text-xs font-medium text-gray-700 mb-1">
                        7. Birthdate
                    </label>
                    <input type="date" id="birthdate" name="birthdate"
                        value="{{ old('birthdate') }}"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:outline-none focus:ring-2 focus:ring-green-500" />
                    @error('birthdate')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 8. Farm Area (hectares) --}}
                <div>
                    <label for="farm_area" class="block text-xs font-medium text-gray-700 mb-1">
                        8. Farm Area (hectares)
                    </label>
                    <input type="number" id="farm_area" name="farm_area"
                        value="{{ old('farm_area') }}"
                        step="any" min="0"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:outline-none focus:ring-2 focus:ring-green-500"
                        placeholder="e.g. 0.10, 0.25, 1.50" />
                    @error('farm_area')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- 9. Geotag --}}
            <div>
                <label for="geotag" class="block text-xs font-medium text-gray-700 mb-1">
                    9. Geotag (Coordinates / Identifier)
                </label>
                <input type="text" id="geotag" name="geotag"
                    value="{{ old('geotag') }}"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500"
                    placeholder="e.g. 9.8321, 124.1984 or Geotag ID" />
                <p class="text-[11px] text-gray-400 mt-1">
                    Optional GPS coordinates or polygon/point geotag identifier.
                </p>
                @error('geotag')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- Buttons --}}
        <div class="flex items-center gap-3 mt-8 pt-5 border-t border-gray-100">
            <button type="submit"
                class="bg-green-700 hover:bg-green-800 text-white
                       text-sm font-medium px-6 py-2.5 rounded-lg transition shadow-xs">
                Save Farmer
            </button>
            <a href="{{ route('farmers.index') }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700
                       text-sm font-medium px-6 py-2.5 rounded-lg transition">
                Cancel
            </a>
        </div>

    </form>
</div>
@endsection
