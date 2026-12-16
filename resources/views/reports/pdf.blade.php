<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'NotoSansDevanagari';
            src: url('{{ public_path('fonts/NotoSansDevanagari.ttf') }}') format('truetype');
        }
        body { font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; font-size: 10px; color: #0f172a; }
        .header { text-align: center; border-bottom: 2px solid #142d4e; padding-bottom: 6px; margin-bottom: 10px; }
        .summary { width: 100%; margin-bottom: 8px; border-collapse: collapse; }
        .summary td { background: #f8fafc; border: 1px solid #cbd5e1; padding: 4px 6px; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; }
        th { background: #142d4e; color: #fff; }
        tfoot td { background: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
<div class="header">
    <strong>{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</strong><br>
    <small>{{ $settings['company_address'] ?? '' }}</small><br>
    <strong>{{ $report['title'] }}</strong>
    ({{ date('d-m-Y', strtotime($filters['date_from'] ?? now()->toDateString())) }} {{ $filters['time_from'] ?? '00:00' }} — {{ date('d-m-Y', strtotime($filters['date_to'] ?? now()->toDateString())) }} {{ $filters['time_to'] ?? '23:59' }})
</div>

@if (! empty($report['opening_summary']))
    @php($os = $report['opening_summary'])
    <table class="summary">
        <tr>
            <td><strong>Opening Cash:</strong> {{ \App\Support\MoneyHelper::formatInr($os['opening_cash']) }}</td>
            <td><strong>Cash In (+):</strong> {{ \App\Support\MoneyHelper::formatInr($os['period_cash_in']) }}</td>
            <td><strong>Online In (+):</strong> {{ \App\Support\MoneyHelper::formatInr($os['period_online_in']) }}</td>
            <td><strong>Cash Used (-):</strong> {{ \App\Support\MoneyHelper::formatInr($os['period_cash_expenses']) }}</td>
            <td><strong>Closing Cash (=):</strong> {{ \App\Support\MoneyHelper::formatInr($os['closing_cash']) }}</td>
            @if (! empty($os['entity_label']))
                <td><strong>{{ $os['entity_label'] }}:</strong> Open {{ \App\Support\MoneyHelper::formatInr($os['entity_opening_due']) }} / Close {{ \App\Support\MoneyHelper::formatInr($os['entity_closing_due']) }}</td>
            @endif
        </tr>
    </table>
@endif

<table>
    <thead>
        <tr>
            @foreach ($report['headings'] as $h)
                <th>{{ $h }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($report['rows'] as $row)
            <tr>
                @foreach ($row as $cell)
                    <td>{{ $cell }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
    @if (! empty($report['totals']))
        <tfoot>
            <tr>
                @foreach ($report['totals'] as $cell)
                    <td>{{ $cell }}</td>
                @endforeach
            </tr>
        </tfoot>
    @endif
</table>
</body>
</html>
