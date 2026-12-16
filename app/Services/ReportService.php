<?php

namespace App\Services;

use App\Enums\CollectionMode;
use App\Enums\DoStatus;
use App\Enums\ExpenseMode;
use App\Enums\LoadClass;
use App\Enums\PaymentMode;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Rate;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class ReportService
{
    public const TYPES = [
        'do_register' => 'DO Register (DO रजिस्टर)',
        'owner_summary' => 'Owner-wise Consolidated Report (मालिक अनुसार समेकित रिपोर्ट)',
        'day_do_summary' => 'Day-wise DO Summary (दैनिक DO सारांश)',
        'vehicle_full' => 'Vehicle-wise Full Report (गाड़ी अनुसार रिपोर्ट)',
        'load_class' => 'Trip-wise Report (ट्रिप क्रम रिपोर्ट)',
        'cash_do' => 'Cash DO Report (नकद DO)',
        'credit_do' => 'Credit DO & Outstanding (उधार DO)',
        'payment_entries' => 'All Payment Entries (क्रेडिट पेमेंट)',
        'vehicle_outstanding' => 'Vehicle-wise Outstanding (बकाया हिसाब)',
        'vehicle_master' => 'Vehicle Master Register (गाड़ी रजिस्टर)',
        'vehicle_rotations' => 'Vehicle Rotation & Trip Follow-up (गाड़ी रोटेशन / ट्रिप)',
        'month_summary' => 'Month-wise Summary (मासिक सारांश)',
        'expense_register' => 'Expense Register (खर्च रजिस्टर)',
        'daily_expense' => 'Daily Expense Summary (दैनिक खर्च)',
        'monthly_expense' => 'Monthly Expense Summary (मासिक खर्च)',
        'category_expense' => 'Category-wise Expense (श्रेणीवार खर्च)',
        'mode_expense' => 'Payment-mode Expense (भुगतान माध्यम)',
        'vendor_expense' => 'Vendor/Person Expense (विक्रेतावार खर्च)',
        'profit_loss' => 'Profit / Loss Summary (लाभ / हानि)',
        'cash_book' => 'Daily Cash Book (रोकड़ बही)',
        'rate_history' => 'Rate Change History (दर इतिहास)',
        'user_audit' => 'User Activity / Audit Report (ऑडिट रिपोर्ट)',
    ];

    public function __construct(
        private readonly LedgerService $ledger,
        private readonly ExpenseService $expenses,
    ) {}

    /**
     * Build report headings, paginated/tabular rows, and totals row for web, Excel/CSV, and PDF.
     */
    public function build(string $type, array $filters, bool $exportAll = false): array
    {
        $from = $filters['date_from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['date_to'] ?? now()->toDateString();
        $timeFrom = $this->normalizeTime($filters['time_from'] ?? null, '00:00');
        $timeTo = $this->normalizeTime($filters['time_to'] ?? null, '23:59');
        $fromAt = "{$from} {$timeFrom}:00";
        $toAt = "{$to} {$timeTo}:59";
        $vehicleId = ! empty($filters['vehicle_id']) ? (int) $filters['vehicle_id'] : null;
        $ownerId = ! empty($filters['owner_id']) ? (int) $filters['owner_id'] : null;
        $mode = $filters['mode'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $report = match ($type) {
            'do_register', 'cash_do', 'credit_do', 'load_class' => $this->doReport($type, $from, $to, $fromAt, $toAt, $vehicleId, $ownerId, $mode, $search, $exportAll),
            'owner_summary' => $this->ownerSummaryReport($from, $to, $fromAt, $toAt, $ownerId, $search),
            'day_do_summary' => $this->dayDoSummary($from, $to, $fromAt, $toAt, $vehicleId, $ownerId),
            'vehicle_full' => $this->vehicleFullReport($from, $to, $fromAt, $toAt, $vehicleId, $ownerId, $search),
            'payment_entries' => $this->paymentEntries($from, $to, $vehicleId, $ownerId, $mode, $search, $exportAll),
            'vehicle_outstanding' => $this->vehicleOutstanding($search, $ownerId),
            'vehicle_master' => $this->vehicleMaster($search, $ownerId),
            'vehicle_rotations' => $this->vehicleRotations($search, $ownerId),
            'month_summary' => $this->monthSummary($from, $to),
            'expense_register' => $this->expenseRegister($from, $to, $vehicleId, $mode, $search, $exportAll),
            'daily_expense' => $this->groupedExpense($from, $to, 'expense_date', 'Date'),
            'monthly_expense' => $this->monthlyExpense($from, $to),
            'category_expense' => $this->categoryExpense($from, $to),
            'mode_expense' => $this->groupedExpense($from, $to, 'mode', 'Payment Mode'),
            'vendor_expense' => $this->groupedExpense($from, $to, 'vendor', 'Vendor / Person'),
            'profit_loss' => $this->profitLoss($from, $to),
            'cash_book' => $this->cashBook($to),
            'rate_history' => $this->rateHistory(),
            'user_audit' => $this->userAudit($fromAt, $toAt, $search, $exportAll),
            default => $this->doReport('do_register', $from, $to, $fromAt, $toAt, $vehicleId, $ownerId, $mode, $search, $exportAll),
        };

        $report['opening_summary'] = $this->buildOpeningSummary($from, $to, $fromAt, $toAt, $ownerId, $vehicleId);

        return $report;
    }

    private function doReport(string $type, string $from, string $to, string $fromAt, string $toAt, ?int $vehicleId, ?int $ownerId, ?string $mode, string $search, bool $exportAll): array
    {
        $ownerVehicleIds = $this->ownerVehicleIds($ownerId);

        $query = DeliveryOrder::query()
            ->with('allocations')
            ->tap(fn (Builder $q) => $this->applyDoWindow($q, $from, $to, $fromAt, $toAt))
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
            ->when($ownerId !== null, function (Builder $q) use ($ownerId, $ownerVehicleIds) {
                $q->where(function (Builder $sub) use ($ownerId, $ownerVehicleIds) {
                    $sub->where('owner_id', $ownerId);
                    if (! empty($ownerVehicleIds)) {
                        $sub->orWhereIn('vehicle_id', $ownerVehicleIds);
                    }
                });
            })
            ->when($type === 'cash_do', fn ($q) => $q->where('cash_amount', '>', 0))
            ->when($type === 'credit_do', fn ($q) => $q->where(fn ($sub) => $sub->where('payment_mode', PaymentMode::Credit->value)->orWhereRaw('(amount - received_amount) > 0')))
            ->when($mode && $type === 'do_register', fn ($q) => $q->where('payment_mode', $mode))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('do_no', 'like', "%{$search}%")
                        ->orWhere('vehicle_number', 'like', "%{$search}%")
                        ->orWhere('owner_name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('do_date')
            ->orderByDesc('id');

        $allActive = (clone $query)->where('status', DoStatus::Active->value)->get();
        $totalAmt = round((float) $allActive->sum('amount'), 2);
        $totalRecv = round((float) $allActive->sum('received_amount'), 2);
        $totalOut = round((float) $allActive->sum(fn ($d) => $d->outstanding()), 2);

        $paginator = $exportAll ? null : $query->paginate(50)->withQueryString();
        $items = $exportAll ? $query->get() : $paginator->getCollection();

        $rows = $items->map(fn (DeliveryOrder $d) => [
            $d->do_no,
            $d->do_date->format('d-m-Y'),
            $d->vehicle_code.' / '.$d->vehicle_number,
            $d->owner_name ?: '-',
            $d->tyre.'T',
            $d->tripLabel(),
            strtoupper($d->payment_mode->value),
            number_format((float) $d->amount, 2, '.', ''),
            number_format((float) $d->received_amount, 2, '.', ''),
            number_format($d->outstanding(), 2, '.', ''),
            strtoupper($d->status->value),
        ]);

        return [
            'title' => $this->appendOwnerTitle(self::TYPES[$type] ?? 'DO Report', $ownerId),
            'headings' => ['DO No', 'Date', 'Vehicle', 'Owner', 'Tyre', 'Trip', 'Mode', 'Amount', 'Received', 'Due', 'Status'],
            'rows' => $rows,
            'totals' => ['TOTAL (Active)', '', '', '', '', '', '', number_format($totalAmt, 2, '.', ''), number_format($totalRecv, 2, '.', ''), number_format($totalOut, 2, '.', ''), ''],
            'paginator' => $paginator,
        ];
    }

    private function dayDoSummary(string $from, string $to, string $fromAt, string $toAt, ?int $vehicleId, ?int $ownerId): array
    {
        $ownerVehicleIds = $this->ownerVehicleIds($ownerId);

        $rows = DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->tap(fn (Builder $q) => $this->applyDoWindow($q, $from, $to, $fromAt, $toAt))
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
            ->when($ownerId !== null, function (Builder $q) use ($ownerId, $ownerVehicleIds) {
                $q->where(function (Builder $sub) use ($ownerId, $ownerVehicleIds) {
                    $sub->where('owner_id', $ownerId);
                    if (! empty($ownerVehicleIds)) {
                        $sub->orWhereIn('vehicle_id', $ownerVehicleIds);
                    }
                });
            })
            ->selectRaw('do_date, COUNT(*) as cnt, SUM(amount) as total_amt, SUM(received_amount) as total_recv, SUM(CASE WHEN load_class = ? THEN 1 ELSE 0 END) as first_cnt, SUM(CASE WHEN load_class = ? THEN 1 ELSE 0 END) as second_cnt', [LoadClass::First->value, LoadClass::Second->value])
            ->groupBy('do_date')
            ->orderByDesc('do_date')
            ->get();

        return [
            'title' => $this->appendOwnerTitle(self::TYPES['day_do_summary'], $ownerId),
            'headings' => ['Date', 'Total DOs', '1st Load', '2nd+ Load', 'Total Amount', 'Cash Received', 'Credit Generated'],
            'rows' => $rows->map(fn ($r) => [
                date('d-m-Y', strtotime($r->do_date)),
                $r->cnt,
                $r->first_cnt,
                $r->second_cnt,
                number_format((float) $r->total_amt, 2, '.', ''),
                number_format((float) $r->total_recv, 2, '.', ''),
                number_format((float) $r->total_amt - (float) $r->total_recv, 2, '.', ''),
            ]),
            'totals' => [
                'TOTAL',
                $rows->sum('cnt'),
                $rows->sum('first_cnt'),
                $rows->sum('second_cnt'),
                number_format((float) $rows->sum('total_amt'), 2, '.', ''),
                number_format((float) $rows->sum('total_recv'), 2, '.', ''),
                number_format((float) $rows->sum('total_amt') - (float) $rows->sum('total_recv'), 2, '.', ''),
            ],
            'paginator' => null,
        ];
    }

    private function vehicleFullReport(string $from, string $to, string $fromAt, string $toAt, ?int $vehicleId, ?int $ownerId, string $search): array
    {
        $ownerVehicleIds = $this->ownerVehicleIds($ownerId);

        $dos = DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->tap(fn (Builder $q) => $this->applyDoWindow($q, $from, $to, $fromAt, $toAt))
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
            ->when($ownerId !== null, function (Builder $q) use ($ownerId, $ownerVehicleIds) {
                $q->where(function (Builder $sub) use ($ownerId, $ownerVehicleIds) {
                    $sub->where('owner_id', $ownerId);
                    if (! empty($ownerVehicleIds)) {
                        $sub->orWhereIn('vehicle_id', $ownerVehicleIds);
                    }
                });
            })
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('vehicle_number', 'like', "%{$search}%")->orWhere('vehicle_code', 'like', "%{$search}%")->orWhere('owner_name', 'like', "%{$search}%")))
            ->selectRaw('vehicle_id, vehicle_code, vehicle_number, COUNT(*) as do_cnt, SUM(amount) as total_amt, SUM(received_amount) as recv_amt')
            ->groupBy('vehicle_id', 'vehicle_code', 'vehicle_number')
            ->orderBy('vehicle_code')
            ->get();

        $paymentsByVehicle = Payment::query()
            ->whereNotNull('vehicle_id')
            ->whereDate('pay_date', '>=', $from)
            ->whereDate('pay_date', '<=', $to)
            ->when($ownerId !== null, fn ($q) => $q->whereIn('vehicle_id', $ownerVehicleIds ?: [-1]))
            ->selectRaw('vehicle_id, SUM(amount + COALESCE(discount_amount, 0)) as paid_amt')
            ->groupBy('vehicle_id')
            ->pluck('paid_amt', 'vehicle_id');

        $ownerAllocsByVehicle = PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->join('delivery_orders', 'delivery_orders.id', '=', 'payment_allocations.delivery_order_id')
            ->whereNull('payments.vehicle_id')
            ->whereDate('payments.pay_date', '>=', $from)
            ->whereDate('payments.pay_date', '<=', $to)
            ->when($ownerId !== null, fn ($q) => $q->where('payments.owner_id', $ownerId))
            ->when($vehicleId, fn ($q) => $q->where('delivery_orders.vehicle_id', $vehicleId))
            ->selectRaw('delivery_orders.vehicle_id as vehicle_id, SUM(payment_allocations.amount) as alloc_amt')
            ->groupBy('delivery_orders.vehicle_id')
            ->pluck('alloc_amt', 'vehicle_id');

        $rows = $dos->map(function ($r) use ($paymentsByVehicle, $ownerAllocsByVehicle) {
            $paid = (float) ($paymentsByVehicle[$r->vehicle_id] ?? 0) + (float) ($ownerAllocsByVehicle[$r->vehicle_id] ?? 0);
            $net = (float) $r->total_amt - (float) $r->recv_amt - $paid;

            return [
                $r->vehicle_code,
                $r->vehicle_number,
                $r->do_cnt,
                number_format((float) $r->total_amt, 2, '.', ''),
                number_format((float) $r->recv_amt, 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format($net, 2, '.', ''),
            ];
        });

        return [
            'title' => $this->appendOwnerTitle(self::TYPES['vehicle_full'], $ownerId),
            'headings' => ['Code', 'Vehicle No', 'DO Count', 'Total DO Amount', 'Cash on DO', 'Credit Payments', 'Net Period Due'],
            'rows' => $rows,
            'totals' => [
                'TOTAL',
                '',
                $dos->sum('do_cnt'),
                number_format((float) $dos->sum('total_amt'), 2, '.', ''),
                number_format((float) $dos->sum('recv_amt'), 2, '.', ''),
                number_format((float) $dos->sum(fn ($r) => (float) ($paymentsByVehicle[$r->vehicle_id] ?? 0) + (float) ($ownerAllocsByVehicle[$r->vehicle_id] ?? 0)), 2, '.', ''),
                '',
            ],
            'paginator' => null,
        ];
    }

    private function paymentEntries(string $from, string $to, ?int $vehicleId, ?int $ownerId, ?string $mode, string $search, bool $exportAll): array
    {
        $ownerVehicleIds = $this->ownerVehicleIds($ownerId);

        $query = Payment::query()
            ->with(['vehicle.owner', 'owner'])
            ->whereDate('pay_date', '>=', $from)
            ->whereDate('pay_date', '<=', $to)
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
            ->when($ownerId !== null, function (Builder $q) use ($ownerId, $ownerVehicleIds): void {
                $q->where(function (Builder $sub) use ($ownerId, $ownerVehicleIds): void {
                    $sub->where('owner_id', $ownerId);
                    if (! empty($ownerVehicleIds)) {
                        $sub->orWhereIn('vehicle_id', $ownerVehicleIds);
                    }
                });
            })
            ->when($mode, fn ($q) => $q->where('mode', $mode))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('receipt_no', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")))
            ->orderByDesc('pay_date')
            ->orderByDesc('id');

        $totalAmt = round((float) (clone $query)->sum('amount'), 2);
        $totalDiscount = round((float) (clone $query)->sum('discount_amount'), 2);
        $totalAdv = round((float) (clone $query)->sum('unallocated_amount'), 2);

        $paginator = $exportAll ? null : $query->paginate(50)->withQueryString();
        $items = $exportAll ? $query->get() : $paginator->getCollection();

        return [
            'title' => $this->appendOwnerTitle(self::TYPES['payment_entries'], $ownerId),
            'headings' => ['Receipt No', 'Date', 'Vehicle', 'Owner', 'Mode', 'Reference', 'Paid Amount', 'Discount', 'Advance Left', 'Note'],
            'rows' => $items->map(fn (Payment $p) => [
                $p->receipt_no,
                $p->pay_date->format('d-m-Y'),
                $p->vehicle ? ($p->vehicle->code.' / '.$p->vehicle->number) : 'All Vehicles (Owner)',
                $p->owner?->name ?? $p->vehicle?->owner?->name ?? $p->vehicle?->owner_name ?? '-',
                $p->mode->value,
                $p->reference ?? '-',
                number_format((float) $p->amount, 2, '.', ''),
                number_format((float) $p->discount_amount, 2, '.', ''),
                number_format((float) $p->unallocated_amount, 2, '.', ''),
                $p->note ?? '',
            ]),
            'totals' => ['TOTAL', '', '', '', '', '', number_format($totalAmt, 2, '.', ''), number_format($totalDiscount, 2, '.', ''), number_format($totalAdv, 2, '.', ''), ''],
            'paginator' => $paginator,
        ];
    }

    private function vehicleOutstanding(string $search, ?int $ownerId = null): array
    {
        $data = $this->ledger->vehicleOutstandings($search, true)
            ->when($ownerId !== null, fn (Collection $col) => $col->filter(fn (array $row): bool => (int) $row['vehicle']->owner_id === $ownerId))
            ->values();

        return [
            'title' => $this->appendOwnerTitle(self::TYPES['vehicle_outstanding'], $ownerId),
            'headings' => ['Code', 'Vehicle No', 'Owner', 'Credit + Opening', 'Paid', 'Outstanding', '0-7d', '8-15d', '16-30d', '30+d'],
            'rows' => $data->map(fn ($r) => [
                $r['vehicle']->code,
                $r['vehicle']->number,
                $r['vehicle']->owner?->name ?? $r['vehicle']->owner_name ?? '-',
                number_format($r['total_credit'], 2, '.', ''),
                number_format($r['total_paid'], 2, '.', ''),
                number_format($r['outstanding'], 2, '.', ''),
                number_format($r['buckets']['0_7'], 2, '.', ''),
                number_format($r['buckets']['8_15'], 2, '.', ''),
                number_format($r['buckets']['16_30'], 2, '.', ''),
                number_format($r['buckets']['30_plus'], 2, '.', ''),
            ]),
            'totals' => [
                'TOTAL', '', '',
                number_format((float) $data->sum('total_credit'), 2, '.', ''),
                number_format((float) $data->sum('total_paid'), 2, '.', ''),
                number_format((float) $data->sum('outstanding'), 2, '.', ''),
                number_format((float) $data->sum('buckets.0_7'), 2, '.', ''),
                number_format((float) $data->sum('buckets.8_15'), 2, '.', ''),
                number_format((float) $data->sum('buckets.16_30'), 2, '.', ''),
                number_format((float) $data->sum('buckets.30_plus'), 2, '.', ''),
            ],
            'paginator' => null,
        ];
    }

    private function vehicleMaster(string $search, ?int $ownerId = null): array
    {
        $vehicles = Vehicle::query()
            ->with('owner')
            ->when($ownerId !== null, fn ($q) => $q->where('owner_id', $ownerId))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('code', 'like', "%{$search}%")->orWhere('number', 'like', "%{$search}%")->orWhere('owner_name', 'like', "%{$search}%")))
            ->orderBy('code')
            ->get();

        return [
            'title' => $this->appendOwnerTitle(self::TYPES['vehicle_master'], $ownerId),
            'headings' => ['Code', 'Number', 'Tyre', 'Type', 'Owner', 'Driver', 'Mobile', 'Status', 'Opening Balance'],
            'rows' => $vehicles->map(fn (Vehicle $v) => [
                $v->code,
                $v->number,
                $v->tyre.'T',
                $v->type ?? '-',
                $v->owner?->name ?? $v->owner_name ?? '-',
                $v->driver_name ?? '-',
                $v->mobile ?? '-',
                strtoupper($v->status->value),
                number_format((float) $v->opening_balance, 2, '.', ''),
            ]),
            'totals' => ['TOTAL VEHICLES: '.$vehicles->count(), '', '', '', '', '', '', '', number_format((float) $vehicles->sum('opening_balance'), 2, '.', '')],
            'paginator' => null,
        ];
    }

    private function vehicleRotations(string $search, ?int $ownerId = null): array
    {
        $rotationHours = max(1, (int) Setting::getValue('do_rotation_hours', 24));
        $now = now();

        $vehicles = Vehicle::query()
            ->with(['owner', 'deliveryOrders' => fn ($q) => $q->where('status', DoStatus::Active->value)->orderBy('do_at')])
            ->when($ownerId !== null, fn ($q) => $q->where('owner_id', $ownerId))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('code', 'like', "%{$search}%")->orWhere('number', 'like', "%{$search}%")->orWhere('owner_name', 'like', "%{$search}%")))
            ->orderBy('code')
            ->get();

        $rows = $vehicles->map(function (Vehicle $v) use ($rotationHours, $now) {
            $dos = $v->deliveryOrders;
            $lastDo = $dos->last();
            $tripCount = $dos->count();
            $gaps = $dos->pluck('hours_since_last_do')->filter(fn ($g) => $g !== null);
            $avgGap = $gaps->isNotEmpty() ? round((float) $gaps->avg(), 2) : null;

            $hoursAgo = $lastDo?->do_at ? round($lastDo->do_at->diffInMinutes($now) / 60, 2) : null;
            $expiresAt = $lastDo?->rotation_expires_at;
            $inWindow = $expiresAt && $now->lte($expiresAt);
            $windowStatus = ! $lastDo
                ? 'No Trips Yet'
                : ($inWindow
                    ? 'Active Window ('.round($now->diffInMinutes($expiresAt) / 60, 1).'h left → Less Rate)'
                    : "Expired (>{$rotationHours}h → Full Rate)");

            return [
                $v->code,
                $v->number,
                $v->tyre.'T',
                $tripCount,
                $lastDo ? "#{$lastDo->trip_no} / R#{$lastDo->rotation_no}" : '-',
                $lastDo?->do_at?->format('d-m-Y H:i') ?? '-',
                $hoursAgo !== null ? "{$hoursAgo} hrs" : '-',
                $avgGap !== null ? "{$avgGap} hrs" : '-',
                $windowStatus,
            ];
        });

        return [
            'title' => $this->appendOwnerTitle(self::TYPES['vehicle_rotations'], $ownerId),
            'headings' => ['Code', 'Vehicle No', 'Tyre', 'Total Trips', 'Last Trip / Rot', 'Last DO Time', 'Since Last DO', 'Avg Turnaround', "{$rotationHours}h Window Status"],
            'rows' => $rows,
            'totals' => [],
            'paginator' => null,
        ];
    }

    /**
     * When owner_id is selected, show every vehicle of that owner with period & total dues.
     * When owner_id is omitted, show one consolidated row per owner across all their vehicles.
     */
    private function ownerSummaryReport(string $from, string $to, string $fromAt, string $toAt, ?int $ownerId, string $search): array
    {
        if ($ownerId !== null) {
            $owner = Owner::query()->findOrFail($ownerId);
            $statement = $this->ledger->ownerStatement($owner, $from, $to);
            $breakdown = $statement['vehicle_breakdown'];

            return [
                'title' => "Owner Report: {$owner->name}".($owner->mobile ? " ({$owner->mobile})" : ''),
                'headings' => ['Code', 'Vehicle No', 'Tyre', 'Period DOs', 'DO Billed', 'Cash on DO', 'Credit Payments', 'Period Net', 'Current Total Due'],
                'rows' => $breakdown->map(fn (array $r): array => [
                    $r['vehicle']->code,
                    $r['vehicle']->number,
                    $r['vehicle']->tyre.'T',
                    $r['do_count'],
                    number_format($r['total_do_amount'], 2, '.', ''),
                    number_format($r['cash_on_do'], 2, '.', ''),
                    number_format($r['credit_payments'], 2, '.', ''),
                    number_format($r['period_net'], 2, '.', ''),
                    number_format($r['current_outstanding'], 2, '.', ''),
                ]),
                'totals' => [
                    'TOTAL ('.$breakdown->count().' Vehicles)',
                    '',
                    '',
                    $breakdown->sum('do_count'),
                    number_format((float) $breakdown->sum('total_do_amount'), 2, '.', ''),
                    number_format((float) $breakdown->sum('cash_on_do'), 2, '.', ''),
                    number_format((float) $breakdown->sum('credit_payments'), 2, '.', ''),
                    number_format((float) $breakdown->sum('period_net'), 2, '.', ''),
                    number_format((float) $breakdown->sum('current_outstanding'), 2, '.', ''),
                ],
                'paginator' => null,
            ];
        }

        $owners = Owner::query()
            ->with(['vehicles' => fn ($q) => $q->withTrashed()])
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        $rows = collect();
        $totals = ['vehicles' => 0, 'dos' => 0, 'billed' => 0.0, 'cash' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0];

        foreach ($owners as $owner) {
            $vehicleIds = $owner->vehicles->pluck('id');
            $dos = DeliveryOrder::query()
                ->where('status', DoStatus::Active->value)
                ->tap(fn (Builder $q) => $this->applyDoWindow($q, $from, $to, $fromAt, $toAt))
                ->where(function (Builder $q) use ($owner, $vehicleIds) {
                    $q->where('owner_id', $owner->id);
                    if ($vehicleIds->isNotEmpty()) {
                        $q->orWhereIn('vehicle_id', $vehicleIds);
                    }
                })
                ->get(['amount', 'received_amount']);

            $paid = (float) Payment::query()
                ->where(function (Builder $q) use ($owner, $vehicleIds): void {
                    $q->where('owner_id', $owner->id);
                    if ($vehicleIds->isNotEmpty()) {
                        $q->orWhereIn('vehicle_id', $vehicleIds);
                    }
                })
                ->whereDate('pay_date', '>=', $from)
                ->whereDate('pay_date', '<=', $to)
                ->selectRaw('COALESCE(SUM(amount + COALESCE(discount_amount, 0)), 0) as settled')
                ->value('settled');

            $billed = round((float) $dos->sum('amount'), 2);
            $cash = round((float) $dos->sum('received_amount'), 2);
            $outstanding = $owner->currentOutstanding();

            $totals['vehicles'] += $owner->vehicles->count();
            $totals['dos'] += $dos->count();
            $totals['billed'] += $billed;
            $totals['cash'] += $cash;
            $totals['paid'] += $paid;
            $totals['outstanding'] += $outstanding;

            $rows->push([
                $owner->name,
                $owner->mobile ?? '-',
                $owner->vehicles->count(),
                $dos->count(),
                number_format($billed, 2, '.', ''),
                number_format($cash, 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format($outstanding, 2, '.', ''),
            ]);
        }

        return [
            'title' => self::TYPES['owner_summary'],
            'headings' => ['Owner Name', 'Mobile', 'Vehicles', 'Period DOs', 'DO Billed', 'Cash on DO', 'Credit Payments', 'Current Total Due'],
            'rows' => $rows,
            'totals' => [
                'TOTAL ('.$owners->count().' Owners)',
                '',
                $totals['vehicles'],
                $totals['dos'],
                number_format($totals['billed'], 2, '.', ''),
                number_format($totals['cash'], 2, '.', ''),
                number_format($totals['paid'], 2, '.', ''),
                number_format($totals['outstanding'], 2, '.', ''),
            ],
            'paginator' => null,
        ];
    }

    /**
     * @return list<int>
     */
    private function ownerVehicleIds(?int $ownerId): array
    {
        if ($ownerId === null) {
            return [];
        }

        return Vehicle::query()
            ->withTrashed()
            ->where('owner_id', $ownerId)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function appendOwnerTitle(string $title, ?int $ownerId): string
    {
        if ($ownerId === null) {
            return $title;
        }

        $name = Owner::query()->where('id', $ownerId)->value('name');

        return $name ? "{$title} — Owner: {$name}" : $title;
    }

    private function monthSummary(string $from, string $to): array
    {
        $dos = DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->whereDate('do_date', '>=', $from)
            ->whereDate('do_date', '<=', $to)
            ->get()
            ->groupBy(fn ($d) => $d->do_date->format('Y-m'));

        $payments = Payment::query()
            ->whereDate('pay_date', '>=', $from)
            ->whereDate('pay_date', '<=', $to)
            ->get()
            ->groupBy(fn ($p) => $p->pay_date->format('Y-m'));

        $expenses = Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->get()
            ->groupBy(fn ($e) => $e->expense_date->format('Y-m'));

        $months = collect()->merge($dos->keys())->merge($payments->keys())->merge($expenses->keys())->unique()->sortDesc()->values();

        $rows = $months->map(function (string $m) use ($dos, $payments, $expenses) {
            $doAmt = (float) ($dos->get($m)?->sum('amount') ?? 0);
            $doCash = (float) ($dos->get($m)?->sum('received_amount') ?? 0);
            $payAmt = (float) ($payments->get($m)?->sum('amount') ?? 0);
            $expAmt = (float) ($expenses->get($m)?->sum('amount') ?? 0);

            return [
                $m,
                $dos->get($m)?->count() ?? 0,
                number_format($doAmt, 2, '.', ''),
                number_format($doCash, 2, '.', ''),
                number_format($payAmt, 2, '.', ''),
                number_format($expAmt, 2, '.', ''),
                number_format($doAmt - $expAmt, 2, '.', ''),
            ];
        });

        return [
            'title' => self::TYPES['month_summary'],
            'headings' => ['Month', 'DO Count', 'DO Billed', 'Cash on DO', 'Credit Collected', 'Expenses', 'Net Profit (Billed - Exp)'],
            'rows' => $rows,
            'totals' => [],
            'paginator' => null,
        ];
    }

    private function expenseRegister(string $from, string $to, ?int $vehicleId, ?string $mode, string $search, bool $exportAll): array
    {
        $query = Expense::query()
            ->with(['category', 'vehicle'])
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
            ->when($mode, fn ($q) => $q->where('mode', $mode))
            ->when($search !== '', fn ($q) => $q->where('vendor', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")->orWhere('expense_no', 'like', "%{$search}%"))
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        $totalAmt = round((float) (clone $query)->sum('amount'), 2);
        $paginator = $exportAll ? null : $query->paginate(50)->withQueryString();
        $items = $exportAll ? $query->get() : $paginator->getCollection();

        return [
            'title' => self::TYPES['expense_register'],
            'headings' => ['Exp No', 'Date', 'Category', 'Mode', 'Vendor', 'Spent By', 'Description', 'Amount'],
            'rows' => $items->map(fn (Expense $e) => [
                $e->expense_no,
                $e->expense_date->format('d-m-Y'),
                $e->category?->name ?? '-',
                strtoupper($e->mode->value),
                $e->vendor ?? '-',
                $e->spent_by ?? '-',
                $e->description ?? '-',
                number_format((float) $e->amount, 2, '.', ''),
            ]),
            'totals' => ['TOTAL', '', '', '', '', '', '', number_format($totalAmt, 2, '.', '')],
            'paginator' => $paginator,
        ];
    }

    private function groupedExpense(string $from, string $to, string $column, string $label): array
    {
        $rows = Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->selectRaw("{$column} as grp, COUNT(*) as cnt, SUM(amount) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->get();

        return [
            'title' => $label.' Expense Summary',
            'headings' => [$label, 'Entries', 'Total Amount'],
            'rows' => $rows->map(fn ($r) => [
                $column === 'expense_date' ? date('d-m-Y', strtotime((string) $r->grp)) : ($r->grp ?: 'Unspecified'),
                $r->cnt,
                number_format((float) $r->total, 2, '.', ''),
            ]),
            'totals' => ['TOTAL', $rows->sum('cnt'), number_format((float) $rows->sum('total'), 2, '.', '')],
            'paginator' => null,
        ];
    }

    private function monthlyExpense(string $from, string $to): array
    {
        $groups = Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->get()
            ->groupBy(fn ($e) => $e->expense_date->format('Y-m'))
            ->sortKeysDesc();

        return [
            'title' => self::TYPES['monthly_expense'],
            'headings' => ['Month', 'Entries', 'Total Expense'],
            'rows' => $groups->map(fn (Collection $items, string $m) => [
                $m,
                $items->count(),
                number_format((float) $items->sum('amount'), 2, '.', ''),
            ])->values(),
            'totals' => ['TOTAL', $groups->flatten()->count(), number_format((float) $groups->flatten()->sum('amount'), 2, '.', '')],
            'paginator' => null,
        ];
    }

    private function categoryExpense(string $from, string $to): array
    {
        $rows = Expense::query()
            ->join('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->whereNull('expenses.deleted_at')
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->selectRaw('expense_categories.name as cat_name, COUNT(*) as cnt, SUM(expenses.amount) as total')
            ->groupBy('expense_categories.name')
            ->orderByDesc('total')
            ->get();

        return [
            'title' => self::TYPES['category_expense'],
            'headings' => ['Category', 'Entries', 'Total Amount'],
            'rows' => $rows->map(fn ($r) => [$r->cat_name, $r->cnt, number_format((float) $r->total, 2, '.', '')]),
            'totals' => ['TOTAL', $rows->sum('cnt'), number_format((float) $rows->sum('total'), 2, '.', '')],
            'paginator' => null,
        ];
    }

    private function profitLoss(string $from, string $to): array
    {
        $doTotal = (float) DeliveryOrder::query()->where('status', DoStatus::Active->value)->whereDate('do_date', '>=', $from)->whereDate('do_date', '<=', $to)->sum('amount');
        $doCash = (float) DeliveryOrder::query()->where('status', DoStatus::Active->value)->whereDate('do_date', '>=', $from)->whereDate('do_date', '<=', $to)->sum('received_amount');
        $creditCollected = (float) Payment::query()->whereDate('pay_date', '>=', $from)->whereDate('pay_date', '<=', $to)->sum('amount');
        $discountTotal = (float) Payment::query()->whereDate('pay_date', '>=', $from)->whereDate('pay_date', '<=', $to)->sum('discount_amount');
        $expTotal = (float) Expense::query()->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('amount');

        $rows = collect([
            ['Total DO Billed Income', number_format($doTotal, 2, '.', '')],
            ['Cash Collected on DOs', number_format($doCash, 2, '.', '')],
            ['Credit Payments Collected', number_format($creditCollected, 2, '.', '')],
            ['Discounts Allowed (Rebate)', number_format($discountTotal, 2, '.', '')],
            ['Total Realized Collection (Cash DO + Payments)', number_format($doCash + $creditCollected, 2, '.', '')],
            ['Total Expenses', number_format($expTotal, 2, '.', '')],
            ['Net Accrual Profit (DO Income - Discounts - Expenses)', number_format($doTotal - $discountTotal - $expTotal, 2, '.', '')],
            ['Net Cash Surplus (Realized - Expenses)', number_format(($doCash + $creditCollected) - $expTotal, 2, '.', '')],
        ]);

        return [
            'title' => self::TYPES['profit_loss'],
            'headings' => ['Particulars', 'Amount (INR)'],
            'rows' => $rows,
            'totals' => [],
            'paginator' => null,
        ];
    }

    private function cashBook(string $date): array
    {
        $cb = $this->expenses->cashBookForDate($date);

        return [
            'title' => self::TYPES['cash_book'].' ('.date('d-m-Y', strtotime($date)).')',
            'headings' => ['Particulars', 'Amount (INR)'],
            'rows' => collect([
                ['Opening Cash Balance', number_format($cb['opening_cash'], 2, '.', '')],
                ['(+) Cash DO Receipts', number_format($cb['cash_do_receipts'], 2, '.', '')],
                ['(+) Cash Credit Payments', number_format($cb['cash_payments'], 2, '.', '')],
                ['(-) Cash Expenses', number_format($cb['cash_expenses'], 2, '.', '')],
                ['(=) Closing Cash Balance', number_format($cb['closing_cash'], 2, '.', '')],
            ]),
            'totals' => [],
            'paginator' => null,
        ];
    }

    private function rateHistory(): array
    {
        $rates = Rate::query()->with('creator')->orderByDesc('effective_from')->orderBy('tyre')->get();

        return [
            'title' => self::TYPES['rate_history'],
            'headings' => ['Tyre', 'First Load Rate', 'Second+ Load Rate', 'Effective From', 'Updated By'],
            'rows' => $rates->map(fn (Rate $r) => [
                $r->tyre.' Tyre',
                number_format((float) $r->first_load_rate, 2, '.', ''),
                number_format((float) $r->second_load_rate, 2, '.', ''),
                $r->effective_from->format('d-m-Y'),
                $r->creator?->username ?? 'System',
            ]),
            'totals' => [],
            'paginator' => null,
        ];
    }

    private function userAudit(string $fromAt, string $toAt, string $search, bool $exportAll): array
    {
        $companyId = TenantContext::id();
        $query = Activity::query()
            ->with('causer')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('created_at', '>=', $fromAt)
            ->where('created_at', '<=', $toAt)
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->orderByDesc('id');

        $paginator = $exportAll ? null : $query->paginate(50)->withQueryString();
        $items = $exportAll ? $query->get() : $paginator->getCollection();

        return [
            'title' => self::TYPES['user_audit'],
            'headings' => ['Timestamp', 'User', 'Module', 'Event', 'Description', 'IP'],
            'rows' => $items->map(fn (Activity $a) => [
                $a->created_at?->format('d-m-Y H:i:s'),
                $a->causer?->username ?? 'System',
                $a->log_name ?? '-',
                $a->event ?? '-',
                $a->description,
                data_get($a->properties, 'ip', '-'),
            ]),
            'totals' => [],
            'paginator' => $paginator,
        ];
    }

    private function normalizeTime(?string $time, string $fallback): string
    {
        $clean = trim((string) $time);
        if (preg_match('/^\d{2}:\d{2}$/', $clean)) {
            return $clean;
        }

        return $fallback;
    }

    private function applyDoWindow(Builder $query, string $from, string $to, string $fromAt, string $toAt): void
    {
        $query->where(function (Builder $q) use ($from, $to, $fromAt, $toAt) {
            $q->where(function (Builder $withAt) use ($fromAt, $toAt) {
                $withAt->whereNotNull('do_at')
                    ->where('do_at', '>=', $fromAt)
                    ->where('do_at', '<=', $toAt);
            })->orWhere(function (Builder $withoutAt) use ($from, $to) {
                $withoutAt->whereNull('do_at')
                    ->whereDate('do_date', '>=', $from)
                    ->whereDate('do_date', '<=', $to);
            });
        });
    }

    /**
     * Opening cash / fund summary + optional owner/vehicle opening & closing due for the report period.
     *
     * @return array<string, mixed>
     */
    private function buildOpeningSummary(string $from, string $to, string $fromAt, string $toAt, ?int $ownerId, ?int $vehicleId): array
    {
        $priorDoCash = (float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->where(function (Builder $q) use ($from, $fromAt) {
                $q->where(fn (Builder $a) => $a->whereNotNull('do_at')->where('do_at', '<', $fromAt))
                    ->orWhere(fn (Builder $b) => $b->whereNull('do_at')->whereDate('do_date', '<', $from));
            })
            ->sum('cash_amount');

        $priorPayCash = (float) Payment::query()
            ->where('mode', CollectionMode::Cash->value)
            ->whereDate('pay_date', '<', $from)
            ->sum('amount');

        $priorExpCash = (float) Expense::query()
            ->where('mode', ExpenseMode::Cash->value)
            ->whereDate('expense_date', '<', $from)
            ->sum('amount');

        $openingCash = round($priorDoCash + $priorPayCash - $priorExpCash, 2);

        $periodDoCash = round((float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->tap(fn (Builder $q) => $this->applyDoWindow($q, $from, $to, $fromAt, $toAt))
            ->sum('cash_amount'), 2);

        $periodDoOnline = round((float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->tap(fn (Builder $q) => $this->applyDoWindow($q, $from, $to, $fromAt, $toAt))
            ->sum('online_amount'), 2);

        $periodPayCash = round((float) Payment::query()
            ->where('mode', CollectionMode::Cash->value)
            ->whereDate('pay_date', '>=', $from)
            ->whereDate('pay_date', '<=', $to)
            ->sum('amount'), 2);

        $periodPayOnline = round((float) Payment::query()
            ->where('mode', '!=', CollectionMode::Cash->value)
            ->whereDate('pay_date', '>=', $from)
            ->whereDate('pay_date', '<=', $to)
            ->sum('amount'), 2);

        $periodCashExpenses = round((float) Expense::query()
            ->where('mode', ExpenseMode::Cash->value)
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->sum('amount'), 2);

        $periodTotalExpenses = round((float) Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->sum('amount'), 2);

        $periodCashIn = round($periodDoCash + $periodPayCash, 2);
        $periodOnlineIn = round($periodDoOnline + $periodPayOnline, 2);
        $closingCash = round($openingCash + $periodCashIn - $periodCashExpenses, 2);

        $summary = [
            'opening_cash' => $openingCash,
            'period_cash_in' => $periodCashIn,
            'period_online_in' => $periodOnlineIn,
            'period_cash_expenses' => $periodCashExpenses,
            'period_total_expenses' => $periodTotalExpenses,
            'closing_cash' => $closingCash,
            'entity_label' => null,
            'entity_opening_due' => null,
            'entity_closing_due' => null,
        ];

        if ($ownerId !== null && ($owner = Owner::query()->find($ownerId))) {
            $statement = $this->ledger->ownerStatement($owner, $from, $to);
            $summary['entity_label'] = "Owner: {$owner->name}";
            $summary['entity_opening_due'] = $statement['opening_balance'];
            $summary['entity_closing_due'] = $statement['summary']['closing_balance'];
        } elseif ($vehicleId !== null && ($vehicle = Vehicle::query()->find($vehicleId))) {
            $statement = $this->ledger->vehicleStatement($vehicle, $from, $to);
            $summary['entity_label'] = "Vehicle: {$vehicle->code} ({$vehicle->number})";
            $summary['entity_opening_due'] = $statement['opening_balance'];
            $summary['entity_closing_due'] = $statement['summary']['closing_balance'];
        }

        return $summary;
    }
}
