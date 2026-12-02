@extends('layouts.app')

@section('title', 'Edit Complaint')
@section('header', 'Edit Complaint Details')

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-2xl shadow p-8">

    <div class="mb-6 rounded-lg border border-da-100 bg-da-50 px-4 py-3">
        <p class="text-2xs font-bold uppercase tracking-[0.12em] text-da-700">
            Reference No.
        </p>
        <p class="mt-0.5 font-mono text-sm font-semibold text-da-800">
            {{ $complaint->reference_number }}
        </p>
        <p class="mt-0.5 text-2xs text-gray-500">
            Current status: <span class="font-semibold text-gray-600">{{ $complaint->status }}</span>
            (use the details page to change status or assign staff)
        </p>
    </div>

    @if($complaint->farmer)
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-3 py-2.5">
            <p class="flex items-center gap-1.5 text-2xs font-bold uppercase tracking-wide text-green-700">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Linked to registered farmer
            </p>
            <p class="mt-1 text-xs text-gray-600">
                <a href="{{ route('farmers.show', $complaint->farmer) }}" class="text-green-700 hover:underline font-medium">
                    {{ $complaint->farmer->full_name }}
                </a>
                @if($complaint->farmer->rsbsa_number)
                    &middot; <span class="font-mono">{{ $complaint->farmer->rsbsa_number }}</span>
                @endif
            </p>
        </div>
    @endif

@php
    $categories = \App\Models\Complaint::CATEGORIES;
    $storedCategory = $complaint->category;
    $editCategory = old('category', \App\Models\Complaint::categoryLabel($storedCategory));
    $isLegacyCategory = ! in_array($storedCategory, $categories, true)
        && ! \App\Models\Complaint::isOtherCategory($storedCategory);
@endphp

    <form method="POST" action="{{ route('complaints.update', $complaint) }}"
        x-data="{
            category: {{ Illuminate\Support\Js::from($editCategory) }},
            otherCategory: {{ Illuminate\Support\Js::from(old('category_other', $complaint->category_other ?? '')) }}
        }">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            {{-- Complainant name --}}
            <div>
                <label for="complainant_name" class="block text-sm font-medium text-gray-700 mb-1">
                    Complainant Name
                </label>
                <input type="text" id="complainant_name" name="complainant_name"
                    value="{{ old('complainant_name', $complaint->complainant_name) }}"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('complainant_name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- RSBSA --}}
            <div>
                <label for="complainant_rsbsa_number" class="block text-sm font-medium text-gray-700 mb-1">
                    RSBSA No.
                </label>
                <input type="text" id="complainant_rsbsa_number" name="complainant_rsbsa_number"
                    value="{{ old('complainant_rsbsa_number', $complaint->complainant_rsbsa_number) }}"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('complainant_rsbsa_number')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Barangay --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Barangay</label>
                <select name="barangay_id"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Barangay --</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ old('barangay_id', $complaint->barangay_id) == $b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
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
                    value="{{ old('contact_number', $complaint->contact_number) }}"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('contact_number')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Category --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Complaint Category <span class="text-red-500">*</span>
                </label>
                <select name="category" x-model="category"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Category --</option>
                    @if($isLegacyCategory)
                        <option value="{{ $storedCategory }}" {{ $editCategory === $storedCategory ? 'selected' : '' }}>
                            {{ $storedCategory }} (existing)
                        </option>
                    @endif
                    @foreach($categories as $c)
                        <option value="{{ $c }}" {{ $editCategory === $c ? 'selected' : '' }}>{{ $c }}</option>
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
                    value="{{ old('reported_at', $complaint->reported_at?->format('Y-m-d\TH:i')) }}"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500" />
                @error('reported_at')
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
                           focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('description', $complaint->description) }}</textarea>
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
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('remarks', $complaint->remarks) }}</textarea>
                @error('remarks')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

        </div>

        <div class="flex gap-3 mt-8">
            <button type="submit"
                class="bg-green-700 hover:bg-green-800 text-white text-sm font-medium
                       px-6 py-2 rounded-lg transition">
                Save Changes
            </button>
            <a href="{{ route('complaints.show', $complaint) }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium
                       px-6 py-2 rounded-lg transition">
                Cancel
            </a>
        </div>

    </form>
</div>
@endsection
