@extends('layouts.app')

@section('title', 'Farmer Records Report Preview')
@section('header', 'Farmer Records Report Preview')

@section('content')

@php
    $title = filled($filters['title'] ?? null) ? $filters['title'] : 'FARMER RECORDS REPORT';
    $municipality = filled($filters['municipality'] ?? null) ? $filters['municipality'] : 'CARMEN';
@endphp

<div class="mx-auto max-w-full">

    <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 text-center shadow">
            <p class="text-2xl font-bold text-green-800">{{ $summary['total'] }}</p>
            <p class="text-xs text-gray-500">Total Farmers</p>
        </div>
        <div class="rounded-xl bg-white p-4 text-center shadow">
            <p class="text-2xl font-bold text-yellow-600">{{ $summary['duplicates'] }}</p>
            <p class="text-xs text-gray-500">Duplicates</p>
        </div>
        <div class="rounded-xl bg-white p-4 text-center shadow">
            <p class="text-2xl font-bold text-green-700">{{ number_format((float) $summary['total_farm_area'], 2) }} ha</p>
            <p class="text-xs text-gray-500">Total Farm Area</p>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="rounded-xl border border-gray-100 bg-white px-4 py-3 shadow-sm">
            <h2 class="text-base font-bold uppercase text-gray-800">{{ $title }}</h2>
            <p class="mt-0.5 text-sm font-semibold text-gray-700">RICE PROGRAM</p>
            <p class="text-xs text-gray-600">PROVINCE: BOHOL</p>
            <p class="text-xs text-gray-600">MUNICIPALITY: {{ strtoupper($municipality) }}</p>
            <p class="mt-1 text-xs text-gray-500">
                Generated: {{ now()->format('F d, Y h:i A') }} | Total records: {{ $summary['total'] }}
            </p>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('reports.farmers.xlsx', $filters) }}"
                class="inline-flex items-center gap-2 rounded-lg border border-green-700 bg-white px-5 py-2 text-sm font-medium text-green-800 transition hover:bg-green-50">
                <x-heroicon-o-table-cells class="h-4 w-4" />
                Export as Excel
            </a>

        </div>
    </div>

    @include('reports.farmers._records-table', ['farmers' => $farmers])

</div>
@endsection

