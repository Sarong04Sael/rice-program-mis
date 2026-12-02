@extends('layouts.app')

@section('title', $farmer->full_name)
@section('header', 'Farmer Profile')

@section('content')

<div class="max-w-3xl mx-auto space-y-5">

    {{-- ── PROFILE CARD ──────────────────────────── --}}
    <div class="bg-white rounded-2xl shadow p-6">

        {{-- Header row --}}
        <div class="flex items-start justify-between mb-5">
            <div>
                <h2 class="text-xl font-bold text-green-800">
                    {{ $farmer->full_name }}
                </h2>
                <p class="text-xs text-gray-400 mt-0.5 font-mono">
                    RSBSA: {{ $farmer->rsbsa_number ?? 'Not provided' }}
                </p>
            </div>
            <div class="flex gap-2">
                @if($farmer->is_duplicate)
                <span class="px-3 py-1 text-xs rounded-full badge-pending">
                    Duplicate
                </span>
                @endif
                <a href="{{ route('farmers.edit', $farmer) }}"
                    class="text-sm bg-blue-100 text-blue-700 px-4 py-1.5
                           rounded-lg hover:bg-blue-200 transition">
                    Edit
                </a>
            </div>
        </div>

        {{-- Details Grid --}}
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">Sex</p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->sex }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Birthdate
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->birthdate
                        ? $farmer->birthdate->format('M d, Y')
                        : '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Contact
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->contact_number ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Farmer Address
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->barangay->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Farm Address
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->farm_location ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Farm Area
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->farm_area !== null
                        ? rtrim(rtrim(number_format((float) $farmer->farm_area, 4), '0'), '.') . ' ha'
                        : '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Geotag
                </p>
                <p class="font-medium text-gray-700 mt-0.5 font-mono text-xs">
                    {{ $farmer->geotag ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Name of FCA
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    {{ $farmer->fca ?: '—' }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs text-gray-400 uppercase tracking-wide">
                    Beneficiary Classification
                </p>
                <p class="font-medium text-gray-700 mt-0.5">
                    @php
                        $flags = collect([
                            '4Ps' => $farmer->is_4ps,
                            'IP' => $farmer->is_ip,
                            'ARB' => $farmer->is_arb,
                            'PWD' => $farmer->is_pwd,
                            'Senior Citizen' => $farmer->is_sc,
                        ])->filter();
                    @endphp
                    {{ $flags->isNotEmpty() ? $flags->keys()->implode(', ') : '—' }}
                </p>
            </div>

        </div>

        {{-- Resolve Duplicate Button --}}
        @if($farmer->is_duplicate)
        <div class="mt-5 pt-5 border-t">
            <form method="POST"
                  action="{{ route('farmers.resolve-duplicate', $farmer) }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="text-sm bg-yellow-100 text-yellow-800 px-5 py-2
                           rounded-lg hover:bg-yellow-200 transition">
                    Mark as Resolved (Remove Duplicate Flag)
                </button>
            </form>
        </div>
        @endif

    </div>

    {{-- ── INTERVENTIONS HISTORY ──────────────────── --}}
    <div class="bg-white rounded-2xl shadow p-6">

        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-gray-700">
                Intervention History
            </h3>
            <a href="{{ route('interventions.create',
                         ['farmer_id' => $farmer->id]) }}"
                class="text-xs bg-green-100 text-green-700 px-4 py-1.5
                       rounded-lg hover:bg-green-200 transition">
                + Add Intervention
            </a>
        </div>

        @if($farmer->interventions->isEmpty())
            <p class="text-sm text-gray-400 text-center py-6">
                No interventions recorded yet.
            </p>
        @else
        <div class="overflow-x-auto max-w-full">
            <table class="w-full text-sm min-w-[500px]">
            <thead>
                <tr class="text-xs text-gray-500 border-b">
                    <th class="pb-2 text-left">Type</th>
                    <th class="pb-2 text-left">Item</th>
                    <th class="pb-2 text-left">Quantity</th>
                    <th class="pb-2 text-left">Agency</th>
                    <th class="pb-2 text-left">Season</th>
                    <th class="pb-2 text-left">Date Received</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($farmer->interventions as $intervention)
                <tr class="hover:bg-green-50">
                    <td class="py-2 font-medium text-gray-700">
                        {{ $intervention->type }}
                    </td>
                    <td class="py-2 text-gray-600">
                        {{ $intervention->intervention_item ?? '—' }}
                    </td>
                    <td class="py-2 text-gray-600">
                        {{ $intervention->quantity !== null
                            ? number_format($intervention->quantity, 2)
                            : '—' }}
                    </td>
                    <td class="py-2 text-gray-600">
                        {{ $intervention->agency->abbreviation ?? '—' }}
                    </td>
                    <td class="py-2 text-gray-600">
                        {{ $intervention->season ?? '—' }}
                    </td>
                    <td class="py-2 text-gray-500 text-xs">
                        {{ $intervention->distribution_date
                            ->format('M d, Y') }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        @endif

    </div>

    {{-- Back button --}}
    <a href="{{ route('farmers.index') }}"
        class="inline-block text-sm text-gray-500 hover:text-green-700
               transition">
        ← Back to Farmer List
    </a>

</div>
@endsection