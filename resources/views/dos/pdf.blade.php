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
        .title { font-size: 16px; font-weight: bold; color: #142d4e; }
        .sub { font-size: 11px; color: #475569; }
        .badge { display: inline-block; background: #142d4e; color: #fff; padding: 3px 12px; margin-top: 6px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        td, th { padding: 4px 6px; text-align: left; }
        .right { text-align: right; }
        .totals td { border-top: 1px solid #cbd5e1; }
        .sig { margin-top: 36px; }
        .sig td { border-top: 1px solid #64748b; text-align: center; width: 45%; padding-top: 4px; }
    </style>
</head>
<body>
<div class="box">
    <div class="header">
        <div class="title">{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</div>
        <div class="sub">{{ $settings['company_address'] ?? '' }}</div>
        @if (!empty($settings['company_gstin']))
            <div class="sub">GSTIN: {{ $settings['company_gstin'] }}</div>
        @endif
        <div class="badge">DELIVERY ORDER (डिलीवरी ऑर्डर)</div>
    </div>

    <table>
        <tr><td><strong>DO No:</strong> {{ $do->do_no }}</td><td class="right"><strong>Date:</strong> {{ $do->do_date->format('d-m-Y') }} {{ substr((string)$do->do_time, 0, 5) }}</td></tr>
        <tr><td><strong>Vehicle Code:</strong> {{ $do->vehicle_code }}</td><td class="right"><strong>Vehicle No:</strong> {{ $do->vehicle_number }}</td></tr>
        <tr><td><strong>Tyre / Type:</strong> {{ $do->tyre }}T {{ $do->vehicle_type ? "({$do->vehicle_type})" : '' }}</td><td class="right"><strong>Trip:</strong> {{ $do->tripLabel() }} (Total #{{ $do->trip_no }} / R{{ $do->rotation_no }})</td></tr>
        <tr><td><strong>Owner:</strong> {{ $do->owner_name ?: '-' }}</td><td class="right"><strong>Driver:</strong> {{ $do->driver_name ?: '-' }} {{ $do->mobile ? "({$do->mobile})" : '' }}</td></tr>
        <tr><td><strong>Loading Place:</strong> {{ $do->loading_place ?: '-' }}</td><td class="right"><strong>Material:</strong> {{ $do->material ?: '-' }} {{ $do->quantity ? "({$do->quantity} {$do->unit})" : '' }}</td></tr>
    </table>

    <table class="totals">
        <tr><td>Payment Mode</td><td class="right"><strong>{{ strtoupper($do->payment_mode->value) }}</strong></td></tr>
        @if ($do->is_prepaid_trip)
            <tr><td>Prepaid Contract</td><td class="right"><strong>Trip #{{ $do->prepaid_trip_index }} (Remaining: {{ $do->prepaid_trips_remaining }})</strong></td></tr>
            <tr><td>DO Amount</td><td class="right"><strong>₹0.00 (Prepaid)</strong></td></tr>
        @else
            <tr><td>DO Amount</td><td class="right"><strong>{{ \App\Support\MoneyHelper::formatInr($do->amount) }}</strong></td></tr>
            @if ((float) $do->cash_amount > 0)
                <tr><td>Cash Received</td><td class="right">{{ \App\Support\MoneyHelper::formatInr($do->cash_amount) }}</td></tr>
            @endif
            @if ((float) $do->online_amount > 0)
                <tr><td>Online / UPI Received{{ $do->online_reference ? " ({$do->online_reference})" : '' }}</td><td class="right">{{ \App\Support\MoneyHelper::formatInr($do->online_amount) }}</td></tr>
            @endif
            <tr><td>Total Paid on DO</td><td class="right">{{ \App\Support\MoneyHelper::formatInr($do->received_amount) }}</td></tr>
            @if ($do->allocatedAmount() > 0)
                <tr><td>Allocated via Payments</td><td class="right">{{ \App\Support\MoneyHelper::formatInr($do->allocatedAmount()) }}</td></tr>
            @endif
            <tr><td>Balance Due</td><td class="right"><strong>{{ \App\Support\MoneyHelper::formatInr($do->outstanding()) }}</strong></td></tr>
        @endif
    </table>

    @if ($do->note)
        <p class="sub"><strong>Note:</strong> {{ $do->note }}</p>
    @endif

    <table class="sig">
        <tr>
            <td>Driver Signature (ड्राइवर हस्ताक्षर)</td>
            <td style="border:none; width:10%;"></td>
            <td>Authorised Signatory (अधिकृत हस्ताक्षर)</td>
        </tr>
    </table>

    @if (!empty($settings['receipt_footer']))
        <div class="sub" style="text-align: center; margin-top: 12px;">{{ $settings['receipt_footer'] }}</div>
    @endif
</div>
</body>
</html>
