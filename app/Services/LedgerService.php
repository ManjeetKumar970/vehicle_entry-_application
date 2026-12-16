<?php

namespace App\Services;

use App\Enums\DoStatus;
use App\Models\DeliveryOrder;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LedgerService
{
    /**
     * Build chronological khata statement for a vehicle with opening & running balances.
     */
    public function vehicleStatement(Vehicle $vehicle, ?string $from = null, ?string $to = null): array
    {
        $openingBalance = (float) $vehicle->opening_balance;

        if ($from) {
            $priorDoNet = (float) DeliveryOrder::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('status', DoStatus::Active->value)
                ->whereDate('do_date', '<', $from)
                ->selectRaw('COALESCE(SUM(amount - received_amount), 0) as net')
                ->value('net');

            $priorPayments = (float) Payment::query()
                ->where('vehicle_id', $vehicle->id)
                ->whereDate('pay_date', '<', $from)
                ->selectRaw('COALESCE(SUM(amount + COALESCE(discount_amount, 0)), 0) as settled')
                ->value('settled');

            $priorOwnerAllocs = (float) PaymentAllocation::query()
                ->whereHas('deliveryOrder', fn (Builder $q) => $q->where('vehicle_id', $vehicle->id)->where('status', DoStatus::Active->value))
                ->whereHas('payment', fn (Builder $q) => $q->whereNull('vehicle_id')->whereDate('pay_date', '<', $from))
                ->sum('amount');

            $openingBalance = round($openingBalance + $priorDoNet - $priorPayments - $priorOwnerAllocs, 2);
        }

        $dos = DeliveryOrder::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('status', DoStatus::Active->value)
            ->when($from, fn ($q) => $q->whereDate('do_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('do_date', '<=', $to))
            ->orderBy('do_date')
            ->orderBy('do_time')
            ->orderBy('id')
            ->get();

        $payments = Payment::query()
            ->where('vehicle_id', $vehicle->id)
            ->when($from, fn ($q) => $q->whereDate('pay_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('pay_date', '<=', $to))
            ->orderBy('pay_date')
            ->orderBy('id')
            ->get();

        $entries = collect();

        foreach ($dos as $do) {
            $payDetail = $do->payment_mode->value;
            if ((float) $do->cash_amount > 0 && (float) $do->online_amount > 0) {
                $payDetail = "split: Cash ₹{$do->cash_amount} + Online ₹{$do->online_amount}";
            } elseif ((float) $do->online_amount > 0) {
                $payDetail = "online ₹{$do->online_amount}".((float) $do->outstanding() > 0 ? ' + credit' : '');
            }

            $entries->push([
                'date' => $do->do_date->toDateString(),
                'sort_time' => $do->do_time ?? '00:00:00',
                'sort_order' => 1,
                'id' => $do->id,
                'type' => 'DO',
                'ref_no' => $do->do_no,
                'particulars' => "{$do->tripLabel()} ({$payDetail})"
                    .($do->loading_place ? " — {$do->loading_place}" : ''),
                'debit' => round((float) $do->amount, 2),
                'credit' => round((float) $do->received_amount, 2),
            ]);
        }

        foreach ($payments as $pay) {
            if ((float) $pay->amount > 0) {
                $entries->push([
                    'date' => $pay->pay_date->toDateString(),
                    'sort_time' => '23:59:59',
                    'sort_order' => 2,
                    'id' => $pay->id,
                    'type' => 'Payment',
                    'ref_no' => $pay->receipt_no,
                    'particulars' => "Payment ({$pay->mode->value})"
                        .($pay->reference ? " Ref: {$pay->reference}" : '')
                        .($pay->note ? " — {$pay->note}" : ''),
                    'debit' => 0.00,
                    'credit' => round((float) $pay->amount, 2),
                ]);
            }

            if ((float) $pay->discount_amount > 0) {
                $entries->push([
                    'date' => $pay->pay_date->toDateString(),
                    'sort_time' => '23:59:59',
                    'sort_order' => 3,
                    'id' => $pay->id,
                    'type' => 'Discount',
                    'ref_no' => $pay->receipt_no,
                    'particulars' => 'Settlement Discount'.($pay->note ? " — {$pay->note}" : ''),
                    'debit' => 0.00,
                    'credit' => round((float) $pay->discount_amount, 2),
                ]);
            }
        }

        $ownerAllocs = PaymentAllocation::query()
            ->with(['payment', 'deliveryOrder'])
            ->whereHas('deliveryOrder', fn (Builder $q) => $q->where('vehicle_id', $vehicle->id)->where('status', DoStatus::Active->value))
            ->whereHas('payment', function (Builder $q) use ($from, $to): void {
                $q->whereNull('vehicle_id')
                    ->when($from, fn (Builder $dq) => $dq->whereDate('pay_date', '>=', $from))
                    ->when($to, fn (Builder $dq) => $dq->whereDate('pay_date', '<=', $to));
            })
            ->get();

        foreach ($ownerAllocs as $alloc) {
            if (! $alloc->payment || ! $alloc->deliveryOrder) {
                continue;
            }
            $entries->push([
                'date' => $alloc->payment->pay_date->toDateString(),
                'sort_time' => '23:59:59',
                'sort_order' => 2,
                'id' => $alloc->payment->id,
                'type' => 'Owner Payment',
                'ref_no' => $alloc->payment->receipt_no,
                'particulars' => "Owner Payment ({$alloc->payment->mode->value}) -> {$alloc->deliveryOrder->do_no}"
                    .((float) $alloc->payment->discount_amount > 0 ? ' (incl. discount share)' : ''),
                'debit' => 0.00,
                'credit' => round((float) $alloc->amount, 2),
            ]);
        }

        $sorted = $entries->sortBy([
            ['date', 'asc'],
            ['sort_order', 'asc'],
            ['sort_time', 'asc'],
            ['id', 'asc'],
        ])->values();

        $running = $openingBalance;
        $rows = $sorted->map(function (array $row) use (&$running) {
            $running = round($running + $row['debit'] - $row['credit'], 2);
            $row['balance'] = $running;

            return $row;
        });

        $totalDo = round((float) $dos->sum('amount'), 2);
        $cashReceivedOnDo = round((float) $dos->sum('received_amount'), 2);
        $creditPayments = round((float) $payments->sum('amount') + (float) $ownerAllocs->sum('amount'), 2);
        $discountsAllowed = round((float) $payments->sum('discount_amount'), 2);

        return [
            'opening_balance' => $openingBalance,
            'rows' => $rows,
            'summary' => [
                'total_do_amount' => $totalDo,
                'cash_received_on_do' => $cashReceivedOnDo,
                'credit_payments_received' => $creditPayments,
                'discounts_allowed' => $discountsAllowed,
                'closing_balance' => $running,
            ],
        ];
    }

    /**
     * Vehicle-wise outstanding with ageing buckets (0-7, 8-15, 16-30, 30+ days).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function vehicleOutstandings(?string $search = null, bool $onlyPositive = false): Collection
    {
        $today = Carbon::today();

        $vehicles = Vehicle::query()
            ->with([
                'owner',
                'deliveryOrders' => fn ($q) => $q->where('status', DoStatus::Active->value)->with('allocations.payment'),
                'payments',
            ])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%")
                        ->orWhere('owner_name', 'like', "%{$search}%")
                        ->orWhere('driver_name', 'like', "%{$search}%")
                        ->orWhereHas('owner', fn (Builder $oq) => $oq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('code')
            ->get();

        return $vehicles->map(function (Vehicle $v) use ($today) {
            $totalDo = round((float) $v->deliveryOrders->sum('amount'), 2);
            $cashOnDo = round((float) $v->deliveryOrders->sum('received_amount'), 2);
            $directSettled = round((float) $v->payments->sum(fn (Payment $p): float => $p->settledAmount()), 2);
            $ownerAllocated = round((float) $v->deliveryOrders->sum(
                fn (DeliveryOrder $do): float => (float) $do->allocations
                    ->filter(fn (PaymentAllocation $a): bool => $a->payment !== null && $a->payment->vehicle_id === null)
                    ->sum('amount')
            ), 2);
            $totalPaid = round($directSettled + $ownerAllocated, 2);
            $unallocatedAdvance = round((float) $v->payments->sum('unallocated_amount'), 2);
            $totalCreditGenerated = round($totalDo - $cashOnDo + (float) $v->opening_balance, 2);
            $netOutstanding = round($totalCreditGenerated - $totalPaid, 2);

            $buckets = ['0_7' => 0.0, '8_15' => 0.0, '16_30' => 0.0, '30_plus' => 0.0];
            $oldestDueDate = null;

            foreach ($v->deliveryOrders as $do) {
                $out = $do->outstanding();
                if ($out <= 0) {
                    continue;
                }

                if (! $oldestDueDate || $do->do_date->lt($oldestDueDate)) {
                    $oldestDueDate = $do->do_date;
                }

                $days = (int) $do->do_date->diffInDays($today);
                if ($days <= 7) {
                    $buckets['0_7'] += $out;
                } elseif ($days <= 15) {
                    $buckets['8_15'] += $out;
                } elseif ($days <= 30) {
                    $buckets['16_30'] += $out;
                } else {
                    $buckets['30_plus'] += $out;
                }
            }

            return [
                'vehicle' => $v,
                'opening_balance' => (float) $v->opening_balance,
                'total_do_amount' => $totalDo,
                'cash_on_do' => $cashOnDo,
                'total_credit' => $totalCreditGenerated,
                'total_paid' => $totalPaid,
                'unallocated_advance' => $unallocatedAdvance,
                'outstanding' => $netOutstanding,
                'oldest_due_date' => $oldestDueDate,
                'buckets' => array_map(fn ($val) => round($val, 2), $buckets),
            ];
        })->when($onlyPositive, fn ($col) => $col->filter(fn ($row) => $row['outstanding'] > 0))->values();
    }

    /**
     * Build consolidated chronological khata statement across all vehicles of an owner.
     *
     * @return array{
     *   opening_balance: float,
     *   rows: Collection<int, array<string, mixed>>,
     *   vehicle_breakdown: Collection<int, array<string, mixed>>,
     *   summary: array<string, mixed>
     * }
     */
    public function ownerStatement(Owner $owner, ?string $from = null, ?string $to = null): array
    {
        $vehicles = $owner->vehicles()->withTrashed()->orderBy('code')->get();
        $vehicleIds = $vehicles->pluck('id');
        $openingBalance = round((float) $owner->opening_balance + (float) $vehicles->sum('opening_balance'), 2);

        $doScope = function (Builder $query) use ($owner, $vehicleIds): void {
            $query->where('owner_id', $owner->id);
            if ($vehicleIds->isNotEmpty()) {
                $query->orWhereIn('vehicle_id', $vehicleIds);
            }
        };

        $paymentScope = function (Builder $query) use ($owner, $vehicleIds): void {
            $query->where('owner_id', $owner->id);
            if ($vehicleIds->isNotEmpty()) {
                $query->orWhereIn('vehicle_id', $vehicleIds);
            }
        };

        if ($from) {
            $priorDoNet = (float) DeliveryOrder::query()
                ->where('status', DoStatus::Active->value)
                ->where($doScope)
                ->whereDate('do_date', '<', $from)
                ->selectRaw('COALESCE(SUM(amount - received_amount), 0) as net')
                ->value('net');

            $priorPayments = (float) Payment::query()
                ->where($paymentScope)
                ->whereDate('pay_date', '<', $from)
                ->selectRaw('COALESCE(SUM(amount + COALESCE(discount_amount, 0)), 0) as settled')
                ->value('settled');

            $openingBalance = round($openingBalance + $priorDoNet - $priorPayments, 2);
        }

        $dos = DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->where($doScope)
            ->when($from, fn (Builder $q) => $q->whereDate('do_date', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('do_date', '<=', $to))
            ->orderBy('do_date')
            ->orderBy('do_time')
            ->orderBy('id')
            ->get();

        $payments = Payment::query()
            ->with(['vehicle', 'allocations.deliveryOrder'])
            ->where($paymentScope)
            ->when($from, fn (Builder $q) => $q->whereDate('pay_date', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('pay_date', '<=', $to))
            ->orderBy('pay_date')
            ->orderBy('id')
            ->get();

        $entries = collect();

        foreach ($dos as $do) {
            $payDetail = $do->payment_mode->value;
            if ((float) $do->cash_amount > 0 && (float) $do->online_amount > 0) {
                $payDetail = "split: Cash ₹{$do->cash_amount} + Online ₹{$do->online_amount}";
            } elseif ((float) $do->online_amount > 0) {
                $payDetail = "online ₹{$do->online_amount}".((float) $do->outstanding() > 0 ? ' + credit' : '');
            }

            $entries->push([
                'date' => $do->do_date->toDateString(),
                'sort_time' => $do->do_time ?? '00:00:00',
                'sort_order' => 1,
                'id' => $do->id,
                'type' => 'DO',
                'vehicle' => "{$do->vehicle_code} ({$do->vehicle_number})",
                'ref_no' => $do->do_no,
                'particulars' => "{$do->vehicle_number} — {$do->tripLabel()} ({$payDetail})"
                    .($do->loading_place ? " — {$do->loading_place}" : ''),
                'debit' => round((float) $do->amount, 2),
                'credit' => round((float) $do->received_amount, 2),
            ]);
        }

        foreach ($payments as $pay) {
            $vehLabel = $pay->vehicle ? $pay->vehicle->number : 'Owner Account (All Vehicles)';
            $vehColumn = $pay->vehicle ? "{$pay->vehicle->code} ({$pay->vehicle->number})" : 'Owner Level';

            if ((float) $pay->amount > 0) {
                $entries->push([
                    'date' => $pay->pay_date->toDateString(),
                    'sort_time' => '23:59:59',
                    'sort_order' => 2,
                    'id' => $pay->id,
                    'type' => 'Payment',
                    'vehicle' => $vehColumn,
                    'ref_no' => $pay->receipt_no,
                    'particulars' => "{$vehLabel} — Payment ({$pay->mode->value})"
                        .($pay->reference ? " Ref: {$pay->reference}" : '')
                        .($pay->note ? " — {$pay->note}" : ''),
                    'debit' => 0.00,
                    'credit' => round((float) $pay->amount, 2),
                ]);
            }

            if ((float) $pay->discount_amount > 0) {
                $entries->push([
                    'date' => $pay->pay_date->toDateString(),
                    'sort_time' => '23:59:59',
                    'sort_order' => 3,
                    'id' => $pay->id,
                    'type' => 'Discount',
                    'vehicle' => $vehColumn,
                    'ref_no' => $pay->receipt_no,
                    'particulars' => "{$vehLabel} — Settlement Discount".($pay->note ? " — {$pay->note}" : ''),
                    'debit' => 0.00,
                    'credit' => round((float) $pay->discount_amount, 2),
                ]);
            }
        }

        $sorted = $entries->sortBy([
            ['date', 'asc'],
            ['sort_order', 'asc'],
            ['sort_time', 'asc'],
            ['id', 'asc'],
        ])->values();

        $running = $openingBalance;
        $rows = $sorted->map(function (array $row) use (&$running): array {
            $running = round($running + $row['debit'] - $row['credit'], 2);
            $row['balance'] = $running;

            return $row;
        });

        $dosByVehicle = $dos->groupBy('vehicle_id');
        $paymentsByVehicle = $payments->whereNotNull('vehicle_id')->groupBy('vehicle_id');
        $ownerLevelAllocsByVehicle = $payments->whereNull('vehicle_id')
            ->flatMap(fn (Payment $p) => $p->allocations)
            ->filter(fn (PaymentAllocation $a): bool => $a->deliveryOrder !== null)
            ->groupBy(fn (PaymentAllocation $a): int => (int) $a->deliveryOrder->vehicle_id);

        $vehicleBreakdown = $vehicles->map(function (Vehicle $vehicle) use ($dosByVehicle, $paymentsByVehicle, $ownerLevelAllocsByVehicle): array {
            $vDos = $dosByVehicle->get($vehicle->id, collect());
            $vPays = $paymentsByVehicle->get($vehicle->id, collect());
            $vOwnerAllocs = $ownerLevelAllocsByVehicle->get($vehicle->id, collect());
            $billed = round((float) $vDos->sum('amount'), 2);
            $cashOnDo = round((float) $vDos->sum('received_amount'), 2);
            $directSettled = (float) $vPays->sum(fn (Payment $p): float => $p->settledAmount());
            $ownerAllocAmt = (float) $vOwnerAllocs->sum('amount');
            $paid = round($directSettled + $ownerAllocAmt, 2);

            return [
                'vehicle' => $vehicle,
                'do_count' => $vDos->count(),
                'total_do_amount' => $billed,
                'cash_on_do' => $cashOnDo,
                'credit_payments' => $paid,
                'period_net' => round($billed - $cashOnDo - $paid, 2),
                'current_outstanding' => $vehicle->currentOutstanding(),
            ];
        });

        $totalDo = round((float) $dos->sum('amount'), 2);
        $cashReceivedOnDo = round((float) $dos->sum('received_amount'), 2);
        $creditPayments = round((float) $payments->sum('amount'), 2);
        $discountsAllowed = round((float) $payments->sum('discount_amount'), 2);

        return [
            'opening_balance' => $openingBalance,
            'rows' => $rows,
            'vehicle_breakdown' => $vehicleBreakdown,
            'summary' => [
                'vehicle_count' => $vehicles->count(),
                'do_count' => $dos->count(),
                'total_do_amount' => $totalDo,
                'cash_received_on_do' => $cashReceivedOnDo,
                'credit_payments_received' => $creditPayments,
                'discounts_allowed' => $discountsAllowed,
                'closing_balance' => $running,
            ],
        ];
    }

    /**
     * Owner-wise consolidated outstandings across all vehicles of each owner.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ownerOutstandings(?string $search = null, bool $onlyPositive = false): Collection
    {
        $today = Carbon::today();

        $owners = Owner::query()
            ->with([
                'payments',
                'vehicles' => fn ($q) => $q->withTrashed()->with([
                    'deliveryOrders' => fn ($dq) => $dq->where('status', DoStatus::Active->value)->with('allocations'),
                    'payments',
                ]),
            ])
            ->when($search, function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhereHas('vehicles', fn (Builder $vq) => $vq->where('number', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->get();

        return $owners->map(function (Owner $owner) use ($today): array {
            $vehicles = $owner->vehicles;
            $opening = round((float) $owner->opening_balance + (float) $vehicles->sum('opening_balance'), 2);
            $allDos = $vehicles->flatMap->deliveryOrders;
            $allPayments = $owner->payments->merge($vehicles->flatMap->payments)->unique('id');

            $totalDo = round((float) $allDos->sum('amount'), 2);
            $cashOnDo = round((float) $allDos->sum('received_amount'), 2);
            $totalPaid = round((float) $allPayments->sum(fn (Payment $p): float => $p->settledAmount()), 2);
            $totalCredit = round($totalDo - $cashOnDo + $opening, 2);
            $netOutstanding = round($totalCredit - $totalPaid, 2);

            $buckets = ['0_7' => 0.0, '8_15' => 0.0, '16_30' => 0.0, '30_plus' => 0.0];
            $oldestDueDate = null;

            foreach ($allDos as $do) {
                $out = $do->outstanding();
                if ($out <= 0) {
                    continue;
                }

                if (! $oldestDueDate || $do->do_date->lt($oldestDueDate)) {
                    $oldestDueDate = $do->do_date;
                }

                $days = (int) $do->do_date->diffInDays($today);
                if ($days <= 7) {
                    $buckets['0_7'] += $out;
                } elseif ($days <= 15) {
                    $buckets['8_15'] += $out;
                } elseif ($days <= 30) {
                    $buckets['16_30'] += $out;
                } else {
                    $buckets['30_plus'] += $out;
                }
            }

            return [
                'owner' => $owner,
                'vehicle_count' => $vehicles->count(),
                'opening_balance' => $opening,
                'total_do_amount' => $totalDo,
                'cash_on_do' => $cashOnDo,
                'total_credit' => $totalCredit,
                'total_paid' => $totalPaid,
                'outstanding' => $netOutstanding,
                'oldest_due_date' => $oldestDueDate,
                'buckets' => array_map(fn ($val) => round($val, 2), $buckets),
            ];
        })->when($onlyPositive, fn (Collection $col) => $col->filter(fn (array $row): bool => $row['outstanding'] > 0))->values();
    }
}
