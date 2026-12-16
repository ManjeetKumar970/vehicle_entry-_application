<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'NotoSansDevanagari';
            src: url('{{ public_path('fonts/NotoSansDevanagari.ttf') }}') format('truetype');
        }
        body { font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; font-size: 12px; color: #0f172a; }
        .box { border: 1px solid #334155; padding: 16px; }
        .header { text-align: center; border-bottom: 2px solid #142d4e; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        .right { text-align: right; }
    </style>
</head>
<body>
<div class="box">
    <div class="header">
        <strong>{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</strong><br>
        <small>{{ $settings['company_address'] ?? '' }}</small><br>
        <strong>PAYMENT RECEIPT: {{ $payment->receipt_no }}</strong>
    </div>
    <p>
        Date: {{ $payment->pay_date->format('d-m-Y') }} |
        Owner: {{ $payment->owner?->name ?? $payment->vehicle?->owner?->name ?? $payment->vehicle?->owner_name ?? '-' }} |
        Vehicle: {{ $payment->vehicle ? "{$payment->vehicle->code} ({$payment->vehicle->number})" : 'Owner Account (All Vehicles)' }} |
        Mode: {{ $payment->mode->value }}<br>
        <strong>Amount Received: {{ \App\Support\MoneyHelper::formatInr($payment->amount) }}</strong>
        @if ((float) $payment->discount_amount > 0)
            | <strong>Discount Allowed: {{ \App\Support\MoneyHelper::formatInr($payment->discount_amount) }}</strong>
            | <strong>Total Settled: {{ \App\Support\MoneyHelper::formatInr($payment->settledAmount()) }}</strong>
        @endif
    </p>
    <table>
        <thead><tr><th>DO No</th><th>Vehicle</th><th>DO Date</th><th class="right">Allocated</th></tr></thead>
        <tbody>
            @foreach ($payment->allocations as $a)
                <tr>
                    <td>{{ $a->deliveryOrder?->do_no }}</td>
                    <td>{{ $a->deliveryOrder?->vehicle_number ?? '-' }}</td>
                    <td>{{ $a->deliveryOrder?->do_date?->format('d-m-Y') }}</td>
                    <td class="right">{{ \App\Support\MoneyHelper::formatInr($a->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ((float) $payment->unallocated_amount > 0)
        <p><strong>Advance Carried Forward: {{ \App\Support\MoneyHelper::formatInr($payment->unallocated_amount) }}</strong></p>
    @endif
</div>
</body>
</html>
