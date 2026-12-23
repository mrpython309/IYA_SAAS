<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report - {{ ucfirst($reportType) }} ({{ $fromDate }} to {{ $endDate }})</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 30px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #059669;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        h1 {
            font-size: 24px;
            color: #059669;
            margin: 0;
        }
        .meta {
            font-size: 13px;
            color: #64748b;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 18px;
            text-align: center;
        }
        .card-val {
            font-size: 32px;
            font-weight: 700;
            color: #059669;
        }
        .card-lbl {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #059669;
            margin-top: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-bottom: 24px;
        }
        th {
            background: #f1f5f9;
            color: #475569;
            padding: 10px 14px;
            text-align: left;
            border-bottom: 1px solid #cbd5e1;
        }
        td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        tr:nth-child(even) {
            background: #fafafa;
        }
        .highlight {
            background: #f0f9ff !important;
            color: #059669;
            font-weight: 600;
        }
        .print-btn {
            background: #059669;
            color: white;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        @media print {
            .print-btn { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Playback Report</h1>
            <div class="meta">
                Type: <strong>{{ ucfirst($reportType) }}</strong> | Item: <strong>{{ $reportData['selected_item_name'] }}</strong> | Period: <strong>{{ $fromDate }}</strong> to <strong>{{ $endDate }}</strong>
            </div>
        </div>
        <button class="print-btn" onclick="window.print()">Print Report</button>
    </div>

    <div class="cards">
        <div class="card">
            <div class="card-val">{{ $reportData['total_hits'] }}</div>
            <div class="card-lbl">HITS</div>
        </div>
        <div class="card">
            <div class="card-val">{{ $reportData['total_duration'] }}</div>
            <div class="card-lbl">DURATION</div>
        </div>
        <div class="card">
            <div class="card-val">{{ $reportData['total_displays'] }}</div>
            <div class="card-lbl">DISPLAYS</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 50px;">#</th>
                <th style="width: 130px;">Day</th>
                <th>Display</th>
                <th style="width: 90px;">Count</th>
                <th style="width: 100px;">Duration</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reportData['rows'] as $r)
                <tr class="{{ $r['index'] === 1 ? 'highlight' : '' }}">
                    <td>{{ $r['index'] }}</td>
                    <td>{{ $r['day'] }}</td>
                    <td>{{ $r['display'] }}</td>
                    <td>{{ $r['count'] }}</td>
                    <td>{{ $r['duration'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 30px; color: #94a3b8;">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
