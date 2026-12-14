<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'NotoSansDevanagari';
            src: url('{{ public_path('fonts/NotoSansDevanagari.ttf') }}') format('truetype');
        }
        body { font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f172a; }
        .header { text-align: center; border-bottom: 2px solid #142d4e; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #142d4e; color: #fff; }
        .right { text-align: right; }
    </style>
</head>
<body>
<div class="header">
    <strong>{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</strong><br>
    <small>{{ $settings['company_address'] ?? '' }}</small><br>
    <strong>VEHICLE KHATA STATEMENT: {{ $vehicle->code }} — {{ $vehicle->number }}</strong>
</div>
<p>Owner: {{ $vehicle->owner_name ?: '-' }} | Mobile: {{ $vehicle->mobile ?: '-' }} | Closing Balance: <strong>{{ \App\Support\MoneyHelper::formatInr($statement['summary']['closing_balance']) }}</strong></p>
<table>
    <thead>
        <tr>
            <th>Date</th><th>Ref</th><th>Particulars</th><th class="right">Debit</th><th class="right">Credit</th><th class="right">Balance</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>-</td><td>OPENING</td><td>Opening Balance</td><td class="right">-</td><td class="right">-</td><td class="right">{{ \App\Support\MoneyHelper::formatInr($statement['opening_balance']) }}</td>
        </tr>
        @foreach ($statement['rows'] as $row)
            <tr>
                <td>{{ date('d-m-Y', strtotime($row['date'])) }}</td>
                <td>{{ $row['ref_no'] }}</td>
                <td>{{ $row['particulars'] }}</td>
                <td class="right">{{ $row['debit'] > 0 ? \App\Support\MoneyHelper::formatInr($row['debit']) : '-' }}</td>
                <td class="right">{{ $row['credit'] > 0 ? \App\Support\MoneyHelper::formatInr($row['credit']) : '-' }}</td>
                <td class="right">{{ \App\Support\MoneyHelper::formatInr($row['balance']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
