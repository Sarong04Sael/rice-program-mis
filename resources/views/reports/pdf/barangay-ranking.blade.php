<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barangay Farmer Ranking</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { margin: 0; padding: 0; color: #1f2937; font-size: 12px; }
        .header { border-bottom: 3px solid #0B4619; padding-bottom: 12px; margin-bottom: 18px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; color: #0B4619; }
        .header p { margin: 0; color: #4b5563; font-size: 11px; }
        .meta { margin-bottom: 14px; font-size: 11px; color: #4b5563; }
        .meta span { background: #f3f4f6; padding: 2px 8px; border-radius: 4px; margin-right: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0B4619; color: #ffffff; text-align: left; padding: 8px 10px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
        th.right, td.right { text-align: right; }
        td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
        tr:nth-child(even) td { background: #f9fafb; }
        .footer { margin-top: 18px; font-size: 9px; color: #9ca3af; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 8px; }
        .rank { display: inline-block; width: 20px; height: 20px; line-height: 20px; text-align: center; border-radius: 50%; background: #e5e7eb; font-weight: bold; font-size: 10px; }
        .rank.top { background: #0B4619; color: #fff; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Farmers per Barangay Ranking</h1>
        <p>Department of Agriculture &middot; Municipality of Carmen, Bohol &mdash; Rice Program MIS</p>
    </div>

    <div class="meta">
        @if($filters['date_from'] ?? null)
            <span>From: {{ \Carbon\Carbon::parse($filters['date_from'])->format('F j, Y') }}</span>
        @endif
        @if($filters['date_to'] ?? null)
            <span>To: {{ \Carbon\Carbon::parse($filters['date_to'])->format('F j, Y') }}</span>
        @endif
        @if($filters['season'] ?? null)
            <span>Season: {{ $filters['season'] }}</span>
        @endif
        @if(empty($filters['date_from']) && empty($filters['date_to']) && empty($filters['season']))
            <span>Full Dataset</span>
        @endif
        <span>Generated: {{ $generatedAt }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 60px;">Rank</th>
                <th>Barangay</th>
                <th class="right" style="width: 110px;">Farmers</th>
                <th class="right" style="width: 120px;">Percentage</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><span class="rank {{ $row['rank'] <= 3 ? 'top' : '' }}">{{ $row['rank'] }}</span></td>
                    <td><strong>{{ $row['name'] }}</strong></td>
                    <td class="right">{{ number_format($row['farmers']) }}</td>
                    <td class="right">{{ number_format($row['percentage'], 1) }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">No barangay data matches the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Rice Program MIS v1.0.0 &middot; DA Municipality of Carmen, Bohol
    </div>

</body>
</html>