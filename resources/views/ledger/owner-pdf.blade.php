<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'NotoSansDevanagari';
            src: url('{{ public_path('fonts/NotoSansDevanagari.ttf') }}') format('truetype');
        }
        body { font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #0f172a; }
        .header { text-align: center; border-bottom: 2px solid #142d4e; padding-bottom: 8px; margin-bottom: 10px; }
        h4 { margin: 10px 0 4px; color: #142d4e; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; }
        th { background: #142d4e; color: #fff; }
        .right { text-align: right; }
    </style>
</head>
<body>
<div class="header">
    <strong>{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</strong><br>
    <small>{{ $settings['company_address'] ?? '' }}</small><br>
    <strong>CONSOLIDATED OWNER KHATA STATEMENT: {{ $owner->name }}</strong>
</div>
<p>
    Mobile: {{ $owner->mobile ?: '-' }} |
    Vehicles: {{ $statement['summary']['vehicle_count'] }} |
    Total DOs: {{ $statement['summary']['do_count'] }} |
    Closing Balance: <strong>{{ \App\Support\MoneyHelper::formatInr($statement['summary']['closing_balance']) }}</strong>
</p>

<h4>Vehicle-wise Summary</h4>
<table>
    <thead>
        <tr>
            <th>Code</th><th>Vehicle No</th><th>Tyre</th><th class="right">DOs</th><th class="right">Billed</th><th class="right">Cash</th><th class="right">Paid</th><th class="right">Current Due</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($statement['vehicle_breakdown'] as $vb)
            <tr>
                <td>{{ $vb['vehicle']->code }}</td>
                <td>{{ $vb['vehicle']->number }}</td>
                <td>{{ $vb['vehicle']->tyre }}T</td>
                <td class="right">{{ $vb['do_count'] }}</td>
                <td class="right">{{ \App\Support\MoneyHelper::formatInr($vb['total_do_amount']) }}</td>
                <td class="right">{{ \App\Support\MoneyHelper::formatInr($vb['cash_on_do']) }}</td>
                <td class="right">{{ \App\Support\MoneyHelper::formatInr($vb['credit_payments']) }}</td>
                <td class="right">{{ \App\Support\MoneyHelper::formatInr($vb['current_outstanding']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h4>Consolidated Ledger Entries</h4>
<table>
    <thead>
        <tr>
            <th>Date</th><th>Ref</th><th>Vehicle &amp; Particulars</th><th class="right">Debit</th><th class="right">Credit</th><th class="right">Balance</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>-</td><td>OPENING</td><td>Combined Opening Balance</td><td class="right">-</td><td class="right">-</td><td class="right">{{ \App\Support\MoneyHelper::formatInr($statement['opening_balance']) }}</td>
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
