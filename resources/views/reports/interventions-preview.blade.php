@extends('layouts.app')

@section('title', 'Intervention Report Preview')
@section('header', 'Intervention Report Preview')

@section('content')

<div class="max-w-5xl mx-auto">

    {{-- Filter Summary --}}
    @if(isset($filters))
    <div class="bg-white rounded-xl shadow p-4 mb-4">
        <p class="text-xs font-medium text-gray-600 mb-2">Applied Filters</p>
        <div class="flex flex-wrap gap-2 text-xs">
            <span class="px-2 py-1 bg-gray-100 rounded">Agency: {{ !empty($filters['agency_id']) ? (App\Models\Agency::find($filters['agency_id'])->abbreviation ?? 'Selected') : 'All Agencies' }}</span>
            <span class="px-2 py-1 bg-gray-100 rounded">Type: {{ $filters['type'] ?? 'All Types' ?: 'All Types' }}</span>
            <span class="px-2 py-1 bg-gray-100 rounded">Item: {{ $filters['intervention_item'] ?? 'All Items' ?: 'All Items' }}</span>
            @if(!empty($filters['funding_source']))
                <span class="px-2 py-1 bg-gray-100 rounded">Funding: {{ $filters['funding_source'] }}</span>
            @endif
            @if(!empty($filters['cropping_season']))
                <span class="px-2 py-1 bg-gray-100 rounded">Cropping Season: {{ $filters['cropping_season'] }}</span>
            @endif
            @if(!empty($filters['cropping_year']))
                <span class="px-2 py-1 bg-gray-100 rounded">Cropping Year: {{ $filters['cropping_year'] }}</span>
            @endif
            @if(!empty($filters['season']))
                <span class="px-2 py-1 bg-gray-100 rounded">Legacy Season: {{ $filters['season'] }}</span>
            @endif
            @if(!empty($filters['date_from']) || !empty($filters['date_to']))
                <span class="px-2 py-1 bg-gray-100 rounded">Date: {{ $filters['date_from'] ?? '...' }} to {{ $filters['date_to'] ?? '...' }}</span>
            @endif
        </div>
    </div>
    @endif

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
        <div class="bg-white rounded-xl shadow p-4 text-center">
            <p class="text-2xl font-bold text-green-800">
                {{ $summary['total'] }}
            </p>
            <p class="text-xs text-gray-500">Total Interventions</p>
        </div>
        <div class="bg-white rounded-xl shadow p-4 text-center">
            <p class="text-2xl font-bold text-blue-700">
                {{ $summary['unique_farmers'] }}
            </p>
            <p class="text-xs text-gray-500">Unique Farmers</p>
        </div>
        <div class="bg-white rounded-xl shadow p-4 text-center col-span-2">
            <p class="text-xs text-gray-500 mb-1">By Type</p>
            <p class="text-sm font-medium text-gray-700">
                @foreach($summary['by_type'] as $type => $count)
                    {{ $type }}: {{ $count }}
                    @if(!$loop->last) · @endif
                @endforeach
            </p>
        </div>
    </div>

    {{-- Export button --}}
    <div class="mb-4 text-right">
        <a href="{{ route('reports.interventions.pdf', $filters) }}"
            class="inline-flex items-center gap-2 bg-green-700 hover:bg-green-800 text-white text-sm
                   font-medium px-5 py-2 rounded-lg transition">
            <x-heroicon-o-document-arrow-down class="w-4 h-4" />
            Export as PDF
        </a>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl shadow-xs border border-gray-100 overflow-x-auto max-w-full">
        <table class="w-full text-sm min-w-[640px]">
            <thead class="bg-green-800 text-white">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left">#</th>
                    <th scope="col" class="px-4 py-3 text-left">Farmer</th>
                    <th scope="col" class="px-4 py-3 text-left">Barangay</th>
                    <th scope="col" class="px-4 py-3 text-left">Type</th>
                    <th scope="col" class="px-4 py-3 text-left">Item</th>
                    <th scope="col" class="px-4 py-3 text-left">Agency</th>
                    <th scope="col" class="px-4 py-3 text-left">Funding</th>
                    <th scope="col" class="px-4 py-3 text-left">Cropping Season</th>
                    <th scope="col" class="px-4 py-3 text-left">Cropping Year</th>
                    <th scope="col" class="px-4 py-3 text-left">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($interventions as $i)
                <tr>
                    <td class="px-4 py-2">
                        {{ $interventions->firstItem() + $loop->index }}
                    </td>
                    <td class="px-4 py-2 font-medium">
                        {{ $i->farmer?->full_name ?? 'No linked farmer' }}
                    </td>
                    <td class="px-4 py-2">
                        {{ $i->farmer?->barangay?->name ?? '—' }}
                    </td>
                    <td class="px-4 py-2">{{ $i->type }}</td>
                    <td class="px-4 py-2">{{ $i->intervention_item ?? '—' }}</td>
                    <td class="px-4 py-2">
                        {{ $i->agency->abbreviation ?? '—' }}
                    </td>
                    <td class="px-4 py-2">{{ $i->funding_source }}</td>
                    <td class="px-4 py-2">{{ $i->cropping_season ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $i->cropping_year ?? '—' }}</td>
                    <td class="px-4 py-2 text-xs">
                        {{ $i->distribution_date->format('M d, Y') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10"
                        class="px-4 py-8 text-center text-gray-400">
                        No records match the selected filters.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $interventions->links() }}
    </div>

</div>
@endsection