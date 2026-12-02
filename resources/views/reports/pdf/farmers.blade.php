@php
    $title = filled($filters['title'] ?? null) ? $filters['title'] : 'FARMER RECORDS REPORT';
    $municipality = filled($filters['municipality'] ?? null) ? $filters['municipality'] : 'CARMEN';
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page {
        margin: 22px 20px 28px 20px;
    }
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 9px;
        color: #1f2937;
        margin: 0;
        padding: 0;
    }
    .header {
        text-align: left;
        margin-bottom: 10px;
        border-bottom: 2px solid #166534;
        padding-bottom: 8px;
    }
    .doc-title {
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        color: #111827;
        margin: 0 0 2px 0;
    }
    .doc-sub {
        font-size: 10px;
        font-weight: bold;
        color: #374151;
        margin: 0;
    }
    .doc-meta {
        font-size: 9px;
        color: #4b5563;
        margin: 1px 0 0 0;
    }
    .generated {
        font-size: 8px;
        color: #6b7280;
        margin-top: 4px;
    }
    table.data {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin-top: 6px;
    }
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }
    tr { page-break-inside: avoid; }
    table.data th,
    table.data td {
        border: 1px solid #d1d5db;
        padding: 4px 5px;
        text-align: left;
        vertical-align: middle;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    table.data thead th {
        background-color: #166534;
        color: #ffffff;
        font-size: 8.5px;
        font-weight: bold;
    }
    table.data tbody td {
        font-size: 8.5px;
        color: #374151;
        background-color: #ffffff;
    }
    table.data tbody tr:nth-child(even) td {
        background-color: #f9fafb;
    }
    .num { font-size: 8px; color: #9ca3af; }
    .mono { font-family: DejaVu Sans Mono, monospace; font-size: 7.5px; }
    .strong { font-weight: bold; color: #1f2937; }
    .no-records {
        text-align: center;
        color: #6b7280;
        padding: 14px;
        font-size: 9px;
    }
</style>
</head>
<body>

    <div class="header">
        <p class="doc-title">{{ $title }}</p>
        <p class="doc-sub">RICE PROGRAM — DEPARTMENT OF AGRICULTURE</p>
        <p class="doc-meta">PROVINCE: BOHOL | MUNICIPALITY: {{ strtoupper($municipality) }}</p>
        <p class="generated">
            Generated: {{ now()->format('F d, Y h:i A') }}
            | Total Records: {{ $summary['total'] ?? $farmers->count() }}
        </p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%;">No.</th>
                <th style="width:11%;">First Name</th>
                <th style="width:9%;">Middle Name</th>
                <th style="width:10%;">Last Name</th>
                <th style="width:13%;">RSBSA No.</th>
                <th style="width:10%;">Farmer Address</th>
                <th style="width:13%;">Farm Address</th>
                <th style="width:8%;">Birthdate</th>
                <th style="width:9%;">Farm Area</th>
                <th style="width:13%;">Geotag</th>
            </tr>
        </thead>
        <tbody>
            @forelse($farmers as $farmer)
            <tr>
                <td class="num">{{ $loop->iteration }}</td>
                <td class="strong">{{ $farmer->first_name }}</td>
                <td>{{ $farmer->middle_name ?: '—' }}</td>
                <td class="strong">{{ $farmer->last_name }}</td>
                <td class="mono">{{ $farmer->rsbsa_number ?? '—' }}</td>
                <td>{{ $farmer->barangay->name ?? '—' }}</td>
                <td>{{ $farmer->farm_location ?: '—' }}</td>
                <td>{{ $farmer->birthdate?->format('m/d/y') ?? '—' }}</td>
                <td>{{ $farmer->farm_area !== null ? rtrim(rtrim(number_format((float) $farmer->farm_area, 4), '0'), '.') . ' ha' : '—' }}</td>
                <td class="mono">{{ $farmer->geotag ?: '—' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="no-records">No farmer records match the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>

