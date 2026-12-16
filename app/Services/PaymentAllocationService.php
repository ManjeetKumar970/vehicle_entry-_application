<?php

namespace App\Services;

use App\Enums\DoStatus;
use App\Models\DayLock;
use App\Models\DeliveryOrder;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentAllocationService
{
    public function __construct(
        private readonly NumberSequenceService $sequences,
    ) {}

    /**
     * Preview remaining balance, vehicle breakdown (for owner), and FIFO DO allocation
     * for either a single vehicle or a fleet owner (including optional discount).
     *
     * @return array<string, mixed>
     */
    public function previewAllocation(?int $vehicleId, float $amount, ?int $ownerId = null, float $discountAmount = 0.0): array
    {
        $vehicleBreakdown = collect();
        $totalBilled = 0.0;
        $totalPaidSoFar = 0.0;
        $totalRemaining = 0.0;
        $openingBalance = 0.0;

        if ($vehicleId) {
            $vehicle = Vehicle::query()->with('owner')->findOrFail($vehicleId);
            $activeDos = DeliveryOrder::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('status', DoStatus::Active->value)
                ->get(['amount', 'received_amount']);

            $openingBalance = (float) $vehicle->opening_balance;
            $totalBilled = round($openingBalance + (float) $activeDos->sum('amount'), 2);
            $totalRemaining = $vehicle->currentOutstanding();
            $totalPaidSoFar = round(max(0.0, $totalBilled - $totalRemaining), 2);

            $openDos = DeliveryOrder::query()
                ->with('allocations')
                ->where('vehicle_id', $vehicle->id)
                ->where('status', DoStatus::Active->value)
                ->orderBy('do_date')
                ->orderBy('do_time')
                ->orderBy('id')
                ->get()
                ->filter(fn (DeliveryOrder $d) => $d->outstanding() > 0)
                ->values();
        } elseif ($ownerId) {
            $owner = Owner::query()->findOrFail($ownerId);
            $vehicles = $owner->vehicles()->withTrashed()->orderBy('code')->get();
            $vehicleIds = $vehicles->pluck('id');

            $activeDos = DeliveryOrder::query()
                ->with('allocations')
                ->where('status', DoStatus::Active->value)
                ->where(function (Builder $q) use ($owner, $vehicleIds) {
                    $q->where('owner_id', $owner->id);
                    if ($vehicleIds->isNotEmpty()) {
                        $q->orWhereIn('vehicle_id', $vehicleIds);
                    }
                })
                ->orderBy('do_date')
                ->orderBy('do_time')
                ->orderBy('id')
                ->get();

            $openingBalance = round((float) $owner->opening_balance + (float) $vehicles->sum('opening_balance'), 2);
            $totalBilled = round($openingBalance + (float) $activeDos->sum('amount'), 2);
            $totalRemaining = $owner->currentOutstanding();
            $totalPaidSoFar = round(max(0.0, $totalBilled - $totalRemaining), 2);

            $openDos = $activeDos->filter(fn (DeliveryOrder $d) => $d->outstanding() > 0)->values();
            $openByVehicle = $openDos->groupBy('vehicle_id');

            $vehicleBreakdown = $vehicles->map(fn (Vehicle $v): array => [
                'id' => $v->id,
                'code' => $v->code,
                'number' => $v->number,
                'tyre' => $v->tyre,
                'outstanding' => $v->currentOutstanding(),
                'open_do_count' => $openByVehicle->get($v->id, collect())->count(),
            ])->values();
        } else {
            $openDos = collect();
        }

        $settledTotal = round($amount + $discountAmount, 2);
        $left = $settledTotal;
        $items = [];

        foreach ($openDos as $do) {
            $out = $do->outstanding();
            $take = min($left, $out);
            if ($take > 0) {
                $items[] = [
                    'do_id' => $do->id,
                    'do_no' => $do->do_no,
                    'do_date' => $do->do_date->format('d-m-Y'),
                    'vehicle' => "{$do->vehicle_code} ({$do->vehicle_number})",
                    'outstanding' => $out,
                    'allocated' => round($take, 2),
                ];
                $left = round($left - $take, 2);
            }
            if ($left <= 0) {
                break;
            }
        }

        return [
            'opening_balance' => $openingBalance,
            'total_billed' => $totalBilled,
            'total_paid_so_far' => $totalPaidSoFar,
            'total_remaining' => $totalRemaining,
            'remaining_after_payment' => round($totalRemaining - $settledTotal, 2),
            'vehicle_breakdown' => $vehicleBreakdown,
            'allocations' => $items,
            'unallocated' => max(0.00, $left),
            'total_outstanding' => round((float) $openDos->sum(fn ($d) => $d->outstanding()), 2),
        ];
    }

    public function createPayment(array $data, User $actor): Payment
    {
        if (DayLock::isDateLocked($data['pay_date'])) {
            throw ValidationException::withMessages([
                'pay_date' => 'यह तिथि लॉक है (Day Locked) — भुगतान दर्ज नहीं किया जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($data, $actor) {
            $receiptNo = $data['receipt_no'] ?? $this->sequences->nextPaymentReceipt($data['pay_date']);
            $vehicleId = ! empty($data['vehicle_id']) ? (int) $data['vehicle_id'] : null;
            $ownerId = ! empty($data['owner_id']) ? (int) $data['owner_id'] : null;

            if ($vehicleId !== null && $ownerId === null) {
                $ownerId = Vehicle::query()->where('id', $vehicleId)->value('owner_id');
                $ownerId = $ownerId !== null ? (int) $ownerId : null;
            }

            $amount = round((float) $data['amount'], 2);
            $discount = round((float) ($data['discount_amount'] ?? 0), 2);
            $settled = round($amount + $discount, 2);

            if ($settled <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'भुगतान राशि या छूट 0 से अधिक होनी चाहिए।',
                ]);
            }

            $payment = Payment::create([
                'receipt_no' => $receiptNo,
                'pay_date' => $data['pay_date'],
                'vehicle_id' => $vehicleId,
                'owner_id' => $ownerId,
                'amount' => $amount,
                'discount_amount' => $discount,
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'unallocated_amount' => $settled,
                'created_by' => $actor->id,
            ]);

            if (! empty($data['manual_allocations'])) {
                $this->applyManualAllocations($payment, $data['manual_allocations']);
            } else {
                $this->allocate($payment);
            }

            return $payment->fresh(['vehicle', 'owner', 'allocations.deliveryOrder']);
        });
    }

    public function updatePayment(Payment $payment, array $data, User $actor): Payment
    {
        if (DayLock::isDateLocked($payment->pay_date->toDateString()) || DayLock::isDateLocked($data['pay_date'])) {
            throw ValidationException::withMessages([
                'pay_date' => 'लॉक की गई तिथि का भुगतान बदला नहीं जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($payment, $data) {
            $oldVehicleId = $payment->vehicle_id;
            $oldOwnerId = $payment->owner_id;

            $vehicleId = ! empty($data['vehicle_id']) ? (int) $data['vehicle_id'] : null;
            $ownerId = ! empty($data['owner_id']) ? (int) $data['owner_id'] : null;
            if ($vehicleId !== null && $ownerId === null) {
                $ownerId = Vehicle::query()->where('id', $vehicleId)->value('owner_id');
                $ownerId = $ownerId !== null ? (int) $ownerId : null;
            }

            $amount = round((float) $data['amount'], 2);
            $discount = round((float) ($data['discount_amount'] ?? 0), 2);
            if (round($amount + $discount, 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'भुगतान राशि या छूट 0 से अधिक होनी चाहिए।',
                ]);
            }

            $payment->update([
                'pay_date' => $data['pay_date'],
                'vehicle_id' => $vehicleId,
                'owner_id' => $ownerId,
                'amount' => $amount,
                'discount_amount' => $discount,
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            $this->reallocateTarget($oldVehicleId, $oldOwnerId);
            if ($vehicleId !== $oldVehicleId || $ownerId !== $oldOwnerId) {
                $this->reallocateTarget($vehicleId, $ownerId);
            }

            return $payment->fresh(['vehicle', 'owner', 'allocations.deliveryOrder']);
        });
    }

    public function deletePayment(Payment $payment, User $actor): void
    {
        if (DayLock::isDateLocked($payment->pay_date->toDateString())) {
            throw ValidationException::withMessages([
                'pay_date' => 'लॉक की गई तिथि का भुगतान हटाया नहीं जा सकता।',
            ]);
        }

        DB::transaction(function () use ($payment) {
            $vehicleId = $payment->vehicle_id;
            $ownerId = $payment->owner_id;
            $payment->allocations()->delete();
            $payment->delete();

            $this->reallocateTarget($vehicleId, $ownerId);
        });
    }

    /**
     * Allocate a payment (+ discount) FIFO to oldest active open DOs of the vehicle or owner.
     */
    public function allocate(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment->allocations()->delete();

            $openDos = $this->openDosForPayment($payment);
            $left = $payment->settledAmount();

            foreach ($openDos as $do) {
                $take = min($left, $do->outstanding());
                if ($take > 0) {
                    PaymentAllocation::create([
                        'payment_id' => $payment->id,
                        'delivery_order_id' => $do->id,
                        'amount' => round($take, 2),
                    ]);
                    $left = round($left - $take, 2);
                }
                if ($left <= 0) {
                    break;
                }
            }

            $payment->update(['unallocated_amount' => max(0.00, $left)]);
        });
    }

    /**
     * Auto-apply any existing advance/unallocated balance from earlier vehicle or owner payments to a newly created DO.
     */
    public function applyAdvanceToDeliveryOrder(DeliveryOrder $do): void
    {
        if ($do->status !== DoStatus::Active) {
            return;
        }

        DB::transaction(function () use ($do) {
            $needed = $do->outstanding();
            if ($needed <= 0) {
                return;
            }

            // Only apply genuine overpayment advance (never consume money that cleared an opening_balance).
            $trueAdvance = 0.0;
            if ($do->owner_id !== null && ($owner = Owner::query()->find($do->owner_id))) {
                $balanceExcludingThisDo = round($owner->currentOutstanding() - $needed, 2);
                $trueAdvance = max(0.0, round(-$balanceExcludingThisDo, 2));
            } elseif ($vehicle = Vehicle::query()->withTrashed()->find($do->vehicle_id)) {
                $balanceExcludingThisDo = round($vehicle->currentOutstanding() - $needed, 2);
                $trueAdvance = max(0.0, round(-$balanceExcludingThisDo, 2));
            }

            $needed = min($needed, $trueAdvance);
            if ($needed <= 0) {
                return;
            }

            $advancePayments = Payment::query()
                ->where('unallocated_amount', '>', 0)
                ->where(function (Builder $q) use ($do) {
                    $q->where('vehicle_id', $do->vehicle_id);
                    if ($do->owner_id !== null) {
                        $q->orWhere(function (Builder $ownerQ) use ($do) {
                            $ownerQ->whereNull('vehicle_id')->where('owner_id', $do->owner_id);
                        });
                    }
                })
                ->orderBy('pay_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($advancePayments as $payment) {
                if ($needed <= 0) {
                    break;
                }

                $available = round((float) $payment->unallocated_amount, 2);
                $take = min($needed, $available);

                if ($take > 0) {
                    $existing = PaymentAllocation::query()
                        ->where('payment_id', $payment->id)
                        ->where('delivery_order_id', $do->id)
                        ->first();

                    if ($existing) {
                        $existing->update(['amount' => round((float) $existing->amount + $take, 2)]);
                    } else {
                        PaymentAllocation::create([
                            'payment_id' => $payment->id,
                            'delivery_order_id' => $do->id,
                            'amount' => round($take, 2),
                        ]);
                    }

                    $payment->update(['unallocated_amount' => round($available - $take, 2)]);
                    $needed = round($needed - $take, 2);
                }
            }
        });
    }

    /**
     * Rebuild all FIFO allocations cleanly for a vehicle (and its owner-level payments if any).
     */
    public function reallocateVehicle(int $vehicleId): void
    {
        $ownerId = Vehicle::query()->withTrashed()->where('id', $vehicleId)->value('owner_id');
        if ($ownerId !== null && Payment::query()->whereNull('vehicle_id')->where('owner_id', $ownerId)->exists()) {
            $this->reallocateOwner((int) $ownerId);

            return;
        }

        DB::transaction(function () use ($vehicleId) {
            $payments = Payment::query()
                ->where('vehicle_id', $vehicleId)
                ->orderBy('pay_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $paymentIds = $payments->pluck('id');
            if ($paymentIds->isNotEmpty()) {
                PaymentAllocation::query()->whereIn('payment_id', $paymentIds)->delete();
            }

            foreach ($payments as $payment) {
                $this->allocate($payment);
            }
        });
    }

    /**
     * Rebuild all FIFO allocations cleanly across all vehicles & owner-level payments of an owner.
     */
    public function reallocateOwner(int $ownerId): void
    {
        DB::transaction(function () use ($ownerId) {
            $vehicleIds = Vehicle::query()->withTrashed()->where('owner_id', $ownerId)->pluck('id');

            $payments = Payment::query()
                ->where(function (Builder $q) use ($ownerId, $vehicleIds) {
                    $q->where('owner_id', $ownerId);
                    if ($vehicleIds->isNotEmpty()) {
                        $q->orWhereIn('vehicle_id', $vehicleIds);
                    }
                })
                ->orderBy('pay_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $paymentIds = $payments->pluck('id');
            if ($paymentIds->isNotEmpty()) {
                PaymentAllocation::query()->whereIn('payment_id', $paymentIds)->delete();
            }

            foreach ($payments as $payment) {
                $this->allocate($payment);
            }
        });
    }

    private function reallocateTarget(?int $vehicleId, ?int $ownerId): void
    {
        if ($vehicleId !== null) {
            $this->reallocateVehicle($vehicleId);
        } elseif ($ownerId !== null) {
            $this->reallocateOwner($ownerId);
        }
    }

    /**
     * @return Collection<int, DeliveryOrder>
     */
    private function openDosForPayment(Payment $payment): Collection
    {
        if ($payment->vehicle_id !== null) {
            return DeliveryOrder::query()
                ->where('vehicle_id', $payment->vehicle_id)
                ->where('status', DoStatus::Active->value)
                ->orderBy('do_date')
                ->orderBy('do_time')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (DeliveryOrder $d) => $d->outstanding() > 0);
        }

        if ($payment->owner_id === null) {
            return collect();
        }

        $vehicleIds = Vehicle::query()->withTrashed()->where('owner_id', $payment->owner_id)->pluck('id');

        return DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->where(function (Builder $q) use ($payment, $vehicleIds) {
                $q->where('owner_id', $payment->owner_id);
                if ($vehicleIds->isNotEmpty()) {
                    $q->orWhereIn('vehicle_id', $vehicleIds);
                }
            })
            ->orderBy('do_date')
            ->orderBy('do_time')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->filter(fn (DeliveryOrder $d) => $d->outstanding() > 0);
    }

    /**
     * Optional manual allocation override across specified DO IDs.
     *
     * @param  array<int|string, float|string>  $manualAllocations  [do_id => amount]
     */
    private function applyManualAllocations(Payment $payment, array $manualAllocations): void
    {
        $left = $payment->settledAmount();
        $ownerVehicleIds = $payment->owner_id !== null
            ? Vehicle::query()->withTrashed()->where('owner_id', $payment->owner_id)->pluck('id')
            : collect();

        foreach ($manualAllocations as $doId => $allocAmount) {
            $alloc = round((float) $allocAmount, 2);
            if ($alloc <= 0 || $left <= 0) {
                continue;
            }

            $do = DeliveryOrder::query()
                ->where('id', (int) $doId)
                ->where('status', DoStatus::Active->value)
                ->when($payment->vehicle_id !== null, fn (Builder $q) => $q->where('vehicle_id', $payment->vehicle_id))
                ->when($payment->vehicle_id === null && $payment->owner_id !== null, function (Builder $q) use ($payment, $ownerVehicleIds) {
                    $q->where(function (Builder $sub) use ($payment, $ownerVehicleIds) {
                        $sub->where('owner_id', $payment->owner_id);
                        if ($ownerVehicleIds->isNotEmpty()) {
                            $sub->orWhereIn('vehicle_id', $ownerVehicleIds);
                        }
                    });
                })
                ->lockForUpdate()
                ->first();

            if (! $do) {
                continue;
            }

            $take = min($alloc, $left, $do->outstanding());
            if ($take > 0) {
                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'delivery_order_id' => $do->id,
                    'amount' => round($take, 2),
                ]);
                $left = round($left - $take, 2);
            }
        }

        $payment->update(['unallocated_amount' => max(0.00, $left)]);
    }
}
