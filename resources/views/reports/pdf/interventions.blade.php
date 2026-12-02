<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1f2937;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #15803d;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 16px;
            color: #14532d;
            margin: 0;
        }
        .header p {
            font-size: 10px;
            color: #6b7280;
            margin: 2px 0;
        }
        .summary {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .summary-box {
            display: table-cell;
            text-align: center;
            padding: 8px;
            border: 1px solid #e5e7eb;
        }
        .summary-box .num {
            font-size: 16px;
            font-weight: bold;
            color: #15803d;
        }
        .summary-box .label {
            font-size: 9px;
            color: #6b7280;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data th {
            background-color: #14532d;
            color: white;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
        }
        table.data td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
        }
        table.data tr:nth-child(even) {
            background-color: #f0fdf4;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
        }
    </style>
</head>
<body>

    {{-- Header --}}
    <div class="header">
        <h1>RICE PROGRAM INTERVENTION REPORT</h1>
        <p>Department of Agriculture — Carmen, Bohol</p>
        @if(isset($filters))
        <p>
            Agency: {{ !empty($filters['agency_id']) ? (App\Models\Agency::find($filters['agency_id'])->abbreviation ?? 'Selected') : 'All Agencies' }}
            | Type: {{ $filters['type'] ?? 'All Types' ?: 'All Types' }}
            | Item: {{ $filters['intervention_item'] ?? 'All Items' ?: 'All Items' }}
            | Cropping Season: {{ $filters['cropping_season'] ?? 'All' ?: 'All' }}
            | Cropping Year: {{ $filters['cropping_year'] ?? 'All' ?: 'All' }}
        </p>
        @endif
        <p>Generated on {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    {{-- Summary --}}
    <div class="summary">
        <div class="summary-box">
            <div class="num">{{ $summary['total'] }}</div>
            <div class="label">TOTAL INTERVENTIONS</div>
        </div>
        <div class="summary-box">
            <div class="num">{{ $summary['unique_farmers'] }}</div>
            <div class="label">UNIQUE FARMERS</div>
        </div>
        @foreach($summary['by_type'] as $type => $count)
        <div class="summary-box">
            <div class="num">{{ $count }}</div>
            <div class="label">{{ strtoupper($type) }}</div>
        </div>
        @endforeach
    </div>

    {{-- Data Table --}}
    <table class="data">
        <thead>
            <tr>
                <th>#</th>
                <th>Farmer</th>
                <th>RSBSA No.</th>
                <th>Barangay</th>
                <th>Type</th>
                <th>Item</th>
                <th>Agency</th>
                <th>Funding</th>
                <th>Cropping Season</th>
                <th>Cropping Year</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($interventions as $i)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $i->farmer?->full_name ?? 'No linked farmer' }}</td>
                <td>{{ $i->farmer?->rsbsa_number ?? '—' }}</td>
                <td>{{ $i->farmer?->barangay?->name ?? '—' }}</td>
                <td>{{ $i->type }}</td>
                <td>{{ $i->intervention_item ?? '—' }}</td>
                <td>{{ $i->agency->abbreviation ?? '—' }}</td>
                <td>{{ $i->funding_source }}</td>
                <td>{{ $i->cropping_season ?? '—' }}</td>
                <td>{{ $i->cropping_year ?? '—' }}</td>
                <td>{{ $i->distribution_date->format('M d, Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Footer --}}
    <div class="footer">
        Rice Program Management Information System — DA Carmen, Bohol<br>
        This is a system-generated report.
    </div>

</body>
</html>