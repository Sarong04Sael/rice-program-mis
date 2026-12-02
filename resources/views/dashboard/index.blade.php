@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Executive Dashboard')

@section('content')
<div class="space-y-3">

@php
    /* ================================================================
       PRESENTATION-LAYER DERIVATIONS ONLY
       Everything below reshapes data that the controller already loaded.
       No queries, no service calls, no changes to any backend contract.
       ================================================================ */

    $hasTopBrgyData      = collect($topBarangays['values'] ?? [])->sum() > 0;
    $hasFundingData      = collect($fundingSummary['values'])->sum() > 0;
    $hasTypeData         = collect($typeSummary['values'])->sum() > 0;

    $barangayTotal = (int) ($metrics['total_barangays'] ?? 0);
    $totalWorksheets = (int) ($metrics['total_worksheets'] ?? ($masterListsOverview['active_worksheets'] ?? 0));

    $govSeries = ['#166534', '#1E3A5F', '#D6A33A', '#0F766E', '#14532D', '#64748B'];
    $typeColorMap = [
        'Seeds' => '#2F6B3A',      // muted green
        'Fertilizer' => '#1F3A5F', // navy blue
        'Machinery' => '#C89A3A',  // gold
        'Training' => '#3F7C78',   // teal
    ];
    $typeDefaultColors = ['#2F6B3A', '#1F3A5F', '#C89A3A', '#3F7C78', '#64748B', '#9333ea'];

    $topBrgyRows = collect($topBarangays['labels'] ?? [])->values();

    $fundingLabels = collect($fundingSummary['labels'] ?? [])->values();
    $fundingValues = collect($fundingSummary['values'] ?? [])->values();
    $fundingTotal  = (int) $fundingValues->sum();
    $fundingLegend = $fundingLabels->map(function ($label, $i) use ($fundingValues, $fundingTotal, $govSeries) {
        $value = (int) $fundingValues->get($i, 0);
        return [
            'label' => $label ?: 'Unspecified',
            'value' => $value,
            'share' => $fundingTotal > 0 ? round(($value / $fundingTotal) * 100, 1) : 0,
            'color' => $govSeries[$i % count($govSeries)],
        ];
    })->values();
    $fundingColors = $fundingLegend->pluck('color')->all();

    $typeLabels = collect($typeSummary['labels'] ?? [])->values();
    $typeValues = collect($typeSummary['values'] ?? [])->values();
    $typeTotal  = (int) $typeValues->sum();
    $typeLegend = $typeLabels->map(function ($label, $i) use ($typeValues, $typeTotal, $typeColorMap, $typeDefaultColors) {
        $value = (int) $typeValues->get($i, 0);
        $name = $label ?: 'Unspecified';
        $color = $typeColorMap[$name] ?? ($typeDefaultColors[$i % count($typeDefaultColors)] ?? '#64748B');
        return [
            'label' => $name,
            'value' => $value,
            'share' => $typeTotal > 0 ? round(($value / $typeTotal) * 100, 1) : 0,
            'color' => $color,
        ];
    })->values();
    $typeColors = $typeLegend->pluck('color')->all();

    $ml = $masterListsOverview ?? ['active_programs' => 0, 'active_worksheets' => 0, 'total_records' => 0, 'archived_programs' => 0, 'records_chart' => ['labels' => [], 'values' => []], 'worksheets_chart' => ['labels' => [], 'values' => []]];
    $hasMlRecords = array_sum($ml['records_chart']['values'] ?? []) > 0 || count($ml['records_chart']['labels'] ?? []) > 0;
    $hasMlWorksheets = array_sum($ml['worksheets_chart']['values'] ?? []) > 0 || count($ml['worksheets_chart']['labels'] ?? []) > 0;
@endphp

{{-- First row – Summary Cards --}}
<section class="mb-2 w-full min-w-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 auto-rows-fr"
    role="region" aria-label="Key Performance Indicators">
    <x-ui.kpi-card
        label="Total Farmers"
        :value="number_format($metrics['total_farmers'])"
        tone="primary"
        hint="Registered records"
        icon='<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' />

    <x-ui.kpi-card
        label="Total Programs"
        :value="number_format($metrics['total_programs'] ?? 0)"
        tone="primary"
        hint="Active programs registered"
        icon='<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>' />

    <x-ui.kpi-card
        label="Interventions Logged"
        :value="number_format($metrics['interventions_logged'])"
        tone="primary"
        :hint="($filters['season'] ?? null) ? $filters['season'] . ' season distributions' : 'Distributions recorded'"
        icon='<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><polyline points="3.29 7 12 12 20.71 7"/>' />

    <x-ui.kpi-card
        label="Total Worksheets"
        :value="number_format($totalWorksheets)"
        tone="secondary"
        hint="Active worksheets across programs"
        icon='<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/>' />
</section>

{{-- Second row – Main Analytics --}}
<section class="mb-4 w-full min-w-0" role="region" aria-label="Top barangays by farmer count">
    <x-ui.panel title="Top 10 Barangays by Farmer Count" subtitle="Barangays with the highest number of registered farmers" tone="primary"
        icon='<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>'>
        <x-slot:header>
            <span class="badge badge-primary">{{ $topBrgyRows->count() }} of {{ $barangayTotal }}</span>
        </x-slot:header>

        @if (! $hasTopBrgyData)
            <div class="empty-state" aria-live="polite">
                <span class="empty-state__icon" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <p class="empty-state__title">No barangay data yet</p>
                <p class="empty-state__subtitle">Barangays will rank here by registered farmer count when records are available.</p>
            </div>
        @else
            <div class="chart-frame h-64 sm:h-72">
                <canvas id="topBarangayChart" role="img" aria-label="Line chart with area fill of top 10 barangays by farmer count"></canvas>
            </div>
        @endif
    </x-ui.panel>
</section>

{{-- Continuous dashboard analytics (no separate Master Lists section) --}}
<section id="interventions-funding-row" class="mb-3 grid w-full min-w-0 grid-cols-1 items-stretch gap-3 lg:grid-cols-[65fr_35fr]" role="region" aria-label="Interventions by type and funding source summary">
    <div class="min-w-0 analytics-col-type">
        <x-ui.panel class="h-full w-full min-w-0 border border-slate-200/80 shadow-sm" body-class="panel-body min-w-0 overflow-visible flex h-full flex-col" title="Interventions by Type" subtitle="Distribution counts per input type" tone="secondary"
            icon='<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>'>
            <x-slot:header>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold tabular-nums tracking-wide text-slate-700">{{ number_format($typeTotal) }} interventions</span>
            </x-slot:header>

            @if (! $hasTypeData)
                <div class="empty-state flex-1 min-h-[200px]" aria-live="polite">
                    <span class="empty-state__icon" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                    </span>
                    <p class="empty-state__title">No intervention data yet</p>
                    <p class="empty-state__subtitle">Intervention type distribution will appear here when inputs are recorded.</p>
                </div>
            @else
                <div class="chart-frame w-full min-w-0 h-[220px] sm:h-[260px] lg:h-[300px]">
                    <canvas id="typeChart" role="img" aria-label="Horizontal bar chart of interventions by type showing distribution counts"></canvas>
                </div>
                <div class="mt-2 flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
                    @foreach ($typeLegend as $row)
                        <div class="flex items-center gap-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-sm" style="background-color: {{ $row['color'] }};"></span>
                            <span class="font-medium">{{ $row['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.panel>
    </div>

    <div class="min-w-0 analytics-col-funding">
        <x-ui.panel class="h-full w-full min-w-0" body-class="panel-body min-w-0 overflow-visible flex h-full flex-col" title="Funding Source Summary" subtitle="Share of interventions by fund" tone="secondary"
            icon='<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>'>
            <x-slot:header>
                <span class="badge badge-primary">{{ number_format($fundingTotal) }} interventions</span>
            </x-slot:header>

            @if (! $hasFundingData)
                <div class="empty-state flex-1" aria-live="polite">
                    <span class="empty-state__icon" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
                    </span>
                    <p class="empty-state__title">No funding data yet</p>
                    <p class="empty-state__subtitle">Intervention funding breakdown will display here when distributions are recorded.</p>
                </div>
            @else
                <div class="chart-frame mx-auto h-[160px] w-full min-w-0 max-w-[240px] sm:h-[190px] sm:max-w-[260px] lg:h-[210px] lg:max-w-[280px] px-2">
                    <canvas id="fundingChart" role="img" aria-label="Doughnut chart of interventions by funding source"></canvas>
                </div>
                <ul class="mt-3 space-y-1.5 border-t border-gray-100 pt-2.5 px-1" role="list">
                    @foreach ($fundingLegend as $row)
                        <li class="flex items-center gap-x-2.5 gap-y-1 text-xs min-w-0">
                            <span class="h-2 w-2 shrink-0 rounded-sm ring-1 ring-inset ring-black/5" style="background-color: {{ $row['color'] }};"></span>
                            <span class="min-w-0 flex-1 text-slate-700 leading-snug break-words" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                            <span class="w-12 shrink-0 text-right font-semibold tabular-nums text-slate-900">{{ number_format($row['value']) }}</span>
                            <span class="w-12 shrink-0 text-right tabular-nums text-slate-500">{{ number_format($row['share'], 1) }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.panel>
    </div>
</section>

<section class="mb-3 grid w-full min-w-0 grid-cols-1 items-stretch gap-3 lg:grid-cols-2" role="region" aria-label="Records and worksheets per program">
    <div class="min-w-0">
        <x-ui.panel class="h-full w-full min-w-0" body-class="panel-body min-w-0 overflow-visible flex h-full flex-col" title="Records per Program" subtitle="Actual record counts in active worksheets, sorted by record count" tone="primary"
            icon='<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M7 16h8"/><path d="M7 12h8"/><path d="M7 8h4"/>'>
            @if (! $hasMlRecords)
                <div class="empty-state flex-1" aria-live="polite">
                    <p class="empty-state__title">No active programs yet</p>
                    <p class="empty-state__subtitle">Active programs and their record counts will appear here. Programs with zero records are included.</p>
                </div>
            @else
                <div class="chart-frame w-full min-w-0 h-[240px] sm:h-[280px] lg:h-[300px]">
                    <canvas id="dashboardRecordsPerProgramChart" role="img" aria-label="Horizontal bar chart of records per program"></canvas>
                </div>
            @endif
        </x-ui.panel>
    </div>

    <div class="min-w-0">
        <x-ui.panel class="h-full w-full min-w-0" body-class="panel-body min-w-0 overflow-visible flex h-full flex-col" title="Worksheets per Program" subtitle="Active worksheet counts per program, sorted by worksheet count" tone="secondary"
            icon='<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/>'>
            @if (! $hasMlWorksheets)
                <div class="empty-state flex-1" aria-live="polite">
                    <p class="empty-state__title">No active programs yet</p>
                    <p class="empty-state__subtitle">Active programs and their worksheet counts will appear here. Programs with zero worksheets are included.</p>
                </div>
            @else
                <div class="chart-frame w-full min-w-0 h-[240px] sm:h-[280px] lg:h-[300px]">
                    <canvas id="dashboardWorksheetsPerProgramChart" role="img" aria-label="Bar chart of worksheets per program"></canvas>
                </div>
            @endif
        </x-ui.panel>
    </div>
</section>



@endsection

@push('scripts')
<script>
    (function () {
        const GOV_PRIMARY   = '#166534';
        const GOV_DARK      = '#14532D';
        const GOV_GRID      = '#E2E8F0';
        const GOV_TEXT      = '#1E293B';
        const GOV_NEUTRAL   = '#64748B';

        function countLabel(label, value) {
            return label + ': ' + new Intl.NumberFormat().format(value);
        }

        function initDashboardCharts() {
            if (typeof Chart === 'undefined') return false;

            @if ($hasTopBrgyData)
            const brgyEl = document.getElementById('topBarangayChart');
            if (brgyEl && !brgyEl.chartInstance) {
                const brgyLabels = @json($topBarangays['labels']);
                const brgyValues = @json($topBarangays['values']).map(Number);
                const maxBrgy = Math.max.apply(null, brgyValues.concat([0]));
                const lineGreen = '#176B3A';
                const fillGreen = 'rgba(23, 107, 58, 0.16)';
                const gridGray = '#E5E7EB';
                const axisGray = '#4B5563';
                const nf = new Intl.NumberFormat();

                function wrapLabel(label, maxChars) {
                    const s = String(label == null ? '' : label).trim();
                    if (s.length <= maxChars) return s;
                    const words = s.split(/\s+/);
                    const lines = [];
                    let line = '';
                    words.forEach(function (w) {
                        const next = line ? line + ' ' + w : w;
                        if (next.length > maxChars && line) { lines.push(line); line = w; }
                        else { line = next; }
                    });
                    if (line) lines.push(line);
                    return lines.length ? lines : [s.slice(0, maxChars)];
                }

                const topBarangayValueLabels = {
                    id: 'topBarangayValueLabels',
                    afterDatasetsDraw(chart) {
                        const meta = chart.getDatasetMeta(0);
                        if (!meta || !meta.data || !meta.data.length) return;
                        const { ctx } = chart;
                        const values = (chart.data.datasets[0] && chart.data.datasets[0].data) ? chart.data.datasets[0].data : [];
                        ctx.save();
                        ctx.font = '600 11px Inter, Arial, sans-serif';
                        ctx.fillStyle = '#374151';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        meta.data.forEach(function (pt, i) {
                            const v = values[i];
                            if (v == null || isNaN(v)) return;
                            const spaceAbove = pt.y - chart.chartArea.top;
                            if (spaceAbove < 14) return; // keep readable; tooltip still shows exact value
                            ctx.fillText(nf.format(v), pt.x, pt.y - 8);
                        });
                        ctx.restore();
                    }
                };

                brgyEl.chartInstance = new Chart(brgyEl.getContext('2d'), {
                    type: 'line',
                    plugins: [topBarangayValueLabels],
                    data: {
                        labels: brgyLabels,
                        datasets: [{
                            label: 'Farmers',
                            data: brgyValues,
                            borderColor: lineGreen,
                            backgroundColor: fillGreen,
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointBackgroundColor: lineGreen,
                            pointBorderColor: '#FFFFFF',
                            pointBorderWidth: 2,
                            pointRadius: 4.5,
                            pointHoverRadius: 6,
                            pointHitRadius: 10,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        animations: { colors: false, x: false, y: false },
                        transitions: { active: { animation: { duration: 0 } } },
                        interaction: { mode: 'nearest', intersect: false },
                        layout: { padding: { top: 18, right: 10, left: 6, bottom: 4 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                enabled: true,
                                backgroundColor: '#FFFFFF',
                                titleColor: '#111827',
                                bodyColor: '#374151',
                                borderColor: '#D1D5DB',
                                borderWidth: 1,
                                displayColors: false,
                                callbacks: {
                                    title: function (items) {
                                        if (!items || !items.length) return '';
                                        const raw = brgyLabels[items[0].dataIndex];
                                        return String(raw == null ? '' : raw);
                                    },
                                    label: function (c) { return 'Farmer count: ' + nf.format(c.parsed.y); }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                suggestedMax: maxBrgy > 0 ? Math.ceil(maxBrgy * 1.2) : 4,
                                grid: { color: gridGray, drawTicks: false },
                                border: { display: false },
                                ticks: {
                                    precision: 0,
                                    padding: 6,
                                    color: axisGray,
                                    font: { size: 11 },
                                    callback: function (v) { return Number.isInteger(v) ? nf.format(v) : ''; }
                                },
                                title: { display: true, text: 'Farmer Count', color: axisGray, font: { size: 11, weight: '500' } }
                            },
                            x: {
                                grid: { display: false },
                                border: { color: gridGray },
                                ticks: {
                                    color: axisGray,
                                    font: { size: 11 },
                                    maxRotation: 0,
                                    minRotation: 0,
                                    autoSkip: false,
                                    padding: 6,
                                    callback: function (value) {
                                        const label = this.getLabelForValue(value);
                                        return wrapLabel(label, 12);
                                    }
                                },
                                title: { display: true, text: 'Barangay', color: axisGray, font: { size: 11, weight: '500' } }
                            }
                        }
                    }
                });
            }
            @endif

            @if ($hasFundingData)
            const fundingEl = document.getElementById('fundingChart');
            if (fundingEl && !fundingEl.chartInstance) {
                const fundingTotal = @json($fundingTotal);
                fundingEl.chartInstance = new Chart(fundingEl.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: @json($fundingSummary['labels']),
                        datasets: [{
                            data: @json($fundingSummary['values']),
                            backgroundColor: @json($fundingColors),
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                            hoverOffset: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        layout: { padding: 6 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (c) {
                                        const v = Number(c.parsed || 0);
                                        const pct = fundingTotal > 0 ? ((v / fundingTotal) * 100).toFixed(1) : '0.0';
                                        return c.label + ': ' + new Intl.NumberFormat().format(v) + ' (' + pct + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
            }
            @endif

            @if ($hasTypeData)
            const typeEl = document.getElementById('typeChart');
            if (typeEl && !typeEl.chartInstance) {
                const typeTotal = @json($typeTotal);
                const typeLabels = @json($typeSummary['labels']);
                const typeValues = @json($typeSummary['values']).map(Number);
                const typeColors = @json($typeColors);
                const typeNf = new Intl.NumberFormat();
                const maxType = Math.max.apply(null, typeValues.concat([0]));

                const typeValueLabels = {
                    id: 'typeValueLabels',
                    afterDatasetsDraw(chart) {
                        const meta = chart.getDatasetMeta(0);
                        if (!meta || !meta.data || !meta.data.length) return;
                        const { ctx, chartArea } = chart;
                        const ds = chart.data.datasets[0];
                        const data = (ds && ds.data) ? ds.data : [];
                        ctx.save();
                        ctx.font = '600 11px Inter, ui-sans-serif, system-ui, sans-serif';
                        ctx.textBaseline = 'middle';
                        meta.data.forEach(function (bar, i) {
                            const v = Number(data[i] || 0);
                            if (!isFinite(v)) return;
                            const text = typeNf.format(v);
                            ctx.textAlign = 'left';
                            ctx.fillStyle = '#1e293b';
                            ctx.fillText(text, bar.x + 8, bar.y);
                        });
                        ctx.restore();
                    }
                };

                typeEl.chartInstance = new Chart(typeEl.getContext('2d'), {
                    type: 'bar',
                    plugins: [typeValueLabels],
                    data: {
                        labels: typeLabels,
                        datasets: [{
                            label: 'Interventions',
                            data: typeValues,
                            backgroundColor: typeColors,
                            hoverBackgroundColor: typeColors,
                            borderWidth: 0,
                            borderRadius: 4,
                            borderSkipped: false,
                            barThickness: 20,
                            maxBarThickness: 22,
                            minBarLength: 2,
                            categoryPercentage: 0.8,
                            barPercentage: 0.9,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        animations: { colors: false, x: false, y: false },
                        transitions: { active: { animation: { duration: 0 } } },
                        layout: { padding: { top: 2, right: 60, bottom: 2, left: 8 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                enabled: true,
                                backgroundColor: '#FFFFFF',
                                titleColor: '#0F172A',
                                bodyColor: '#334155',
                                borderColor: '#E2E8F0',
                                borderWidth: 1,
                                displayColors: true,
                                boxPadding: 4,
                                padding: 8,
                                callbacks: {
                                    title: function (items) { return (items && items[0]) ? items[0].label : ''; },
                                    label: function (c) {
                                        const v = Number(c.parsed.x || 0);
                                        const pct = typeTotal > 0 ? ((v / typeTotal) * 100).toFixed(1) : '0.0';
                                        return ' ' + typeNf.format(v) + ' (' + pct + '%)';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                suggestedMax: maxType > 0 ? Math.ceil(maxType * 1.15) : 4,
                                grid: { color: '#f1f5f9', drawTicks: false, lineWidth: 1 },
                                border: { display: false },
                                ticks: {
                                    precision: 0,
                                    color: '#64748B',
                                    font: { size: 10 },
                                    padding: 4,
                                    maxTicksLimit: 5,
                                    callback: function (v) { return Number.isInteger(v) ? typeNf.format(v) : ''; }
                                }
                            },
                            y: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: {
                                    color: '#475569',
                                    font: { size: 12, weight: '500' },
                                    padding: 10,
                                    autoSkip: false
                                }
                            }
                        }
                    }
                });
            }
            @endif

            const mlNf = new Intl.NumberFormat();
            const mlRecordsEl = document.getElementById('dashboardRecordsPerProgramChart');
            if (mlRecordsEl && !mlRecordsEl.chartInstance) {
                const labels = @json($ml['records_chart']['labels'] ?? []);
                const values = (@json($ml['records_chart']['values'] ?? [])).map(Number);
                if (labels.length) {
            mlRecordsEl.chartInstance = new Chart(mlRecordsEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{ label: 'Records', data: values, backgroundColor: GOV_PRIMARY, borderRadius: 4, borderSkipped: false, barThickness: 18, maxBarThickness: 22, categoryPercentage: 0.8, barPercentage: 0.9 }]
                },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return 'Records: ' + mlNf.format(c.parsed.x || 0); } } } },
                layout: { padding: { left: 6, right: 50, top: 2, bottom: 2 } },
                scales: {
                    x: { beginAtZero: true, grid: { color: GOV_GRID, drawTicks: false }, border: { display: false }, ticks: { precision: 0, color: GOV_NEUTRAL, font: { size: 10 }, maxTicksLimit: 5, callback: function (v) { return Number.isInteger(v) ? mlNf.format(v) : ''; } } },
                    y: { grid: { display: false }, border: { display: false }, ticks: { color: GOV_TEXT, font: { size: 11 }, autoSkip: false, padding: 6 } }
                }
            }
            });
                }
            }

            const mlWorksheetsEl = document.getElementById('dashboardWorksheetsPerProgramChart');
            if (mlWorksheetsEl && !mlWorksheetsEl.chartInstance) {
                const labels = @json($ml['worksheets_chart']['labels'] ?? []);
                const values = (@json($ml['worksheets_chart']['values'] ?? [])).map(Number);
                if (labels.length) {
            mlWorksheetsEl.chartInstance = new Chart(mlWorksheetsEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{ label: 'Worksheets', data: values, backgroundColor: '#0F766E', borderRadius: 4, borderSkipped: false, barThickness: 18, maxBarThickness: 22, categoryPercentage: 0.8, barPercentage: 0.9 }]
                },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return 'Worksheets: ' + mlNf.format(c.parsed.y || 0); } } } },
                layout: { padding: { left: 8, right: 16, top: 4, bottom: 4 } },
                scales: {
                    y: { beginAtZero: true, grid: { color: GOV_GRID, drawTicks: false }, border: { display: false }, ticks: { precision: 0, color: GOV_NEUTRAL, font: { size: 10 }, maxTicksLimit: 5, callback: function (v) { return Number.isInteger(v) ? mlNf.format(v) : ''; } } },
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: GOV_TEXT, font: { size: 11 }, autoSkip: false, maxRotation: 40, minRotation: 0, padding: 4 } }
                }
            }
            });
                }
            }

            return true;
        }

        if (!initDashboardCharts()) {
            window.addEventListener('chartjs-ready', initDashboardCharts);
            document.addEventListener('DOMContentLoaded', initDashboardCharts);
            window.addEventListener('load', initDashboardCharts);
            let attempts = 0;
            const timer = setInterval(function () {
                attempts++;
                if (initDashboardCharts() || attempts > 50) clearInterval(timer);
            }, 100);
        }
    })();
</script>
@endpush