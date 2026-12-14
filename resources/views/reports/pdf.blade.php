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
    ({{ date('d-m-Y', strtotime($filters['date_from'] ?? now()->toDateString())) }} — {{ date('d-m-Y', strtotime($filters['date_to'] ?? now()->toDateString())) }})
</div>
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
