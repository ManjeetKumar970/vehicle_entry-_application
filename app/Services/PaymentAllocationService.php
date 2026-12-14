<?php

namespace App\Services;

use App\Enums\DoStatus;
use App\Models\DayLock;
use App\Models\DeliveryOrder;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentAllocationService
{
    public function __construct(
        private readonly NumberSequenceService $sequences,
    ) {}

    /**
     * Preview how a proposed payment amount would allocate FIFO across open DOs.
     */
    public function previewAllocation(int $vehicleId, float $amount): array
    {
        $openDos = DeliveryOrder::query()
            ->with('allocations')
            ->where('vehicle_id', $vehicleId)
            ->where('status', DoStatus::Active->value)
            ->orderBy('do_date')
            ->orderBy('do_time')
            ->orderBy('id')
            ->get()
            ->filter(fn (DeliveryOrder $d) => $d->outstanding() > 0)
            ->values();

        $left = round($amount, 2);
        $items = [];

        foreach ($openDos as $do) {
            $out = $do->outstanding();
            $take = min($left, $out);
            if ($take > 0) {
                $items[] = [
                    'do_id' => $do->id,
                    'do_no' => $do->do_no,
                    'do_date' => $do->do_date->format('d-m-Y'),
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

            $payment = Payment::create([
                'receipt_no' => $receiptNo,
                'pay_date' => $data['pay_date'],
                'vehicle_id' => $data['vehicle_id'],
                'amount' => round((float) $data['amount'], 2),
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'unallocated_amount' => round((float) $data['amount'], 2),
                'created_by' => $actor->id,
            ]);

            if (! empty($data['manual_allocations'])) {
                $this->applyManualAllocations($payment, $data['manual_allocations']);
            } else {
                $this->allocate($payment);
            }

            return $payment->fresh(['vehicle', 'allocations.deliveryOrder']);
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

            $payment->update([
                'pay_date' => $data['pay_date'],
                'vehicle_id' => $data['vehicle_id'],
                'amount' => round((float) $data['amount'], 2),
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            $this->reallocateVehicle($oldVehicleId);
            if ((int) $data['vehicle_id'] !== (int) $oldVehicleId) {
                $this->reallocateVehicle((int) $data['vehicle_id']);
            }

            return $payment->fresh(['vehicle', 'allocations.deliveryOrder']);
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
            $payment->allocations()->delete();
            $payment->delete();

            // Re-run FIFO for remaining payments of this vehicle so older advances/other payments settle properly.
            $this->reallocateVehicle($vehicleId);
        });
    }

    /**
     * Allocate a payment FIFO to oldest active open DOs of the vehicle.
     */
    public function allocate(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment->allocations()->delete();

            $openDos = DeliveryOrder::query()
                ->where('vehicle_id', $payment->vehicle_id)
                ->where('status', DoStatus::Active->value)
                ->orderBy('do_date')
                ->orderBy('do_time')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (DeliveryOrder $d) => $d->outstanding() > 0);

            $left = round((float) $payment->amount, 2);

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
     * Auto-apply any existing advance/unallocated balance from earlier payments to a newly created DO.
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

            $advancePayments = Payment::query()
                ->where('vehicle_id', $do->vehicle_id)
                ->where('unallocated_amount', '>', 0)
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
     * Rebuild all FIFO allocations cleanly for a vehicle (used after DO edit/cancel or payment edit/delete).
     */
    public function reallocateVehicle(int $vehicleId): void
    {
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
     * Optional manual allocation override across specified DO IDs.
     *
     * @param  array<int|string, float|string>  $manualAllocations  [do_id => amount]
     */
    private function applyManualAllocations(Payment $payment, array $manualAllocations): void
    {
        $left = round((float) $payment->amount, 2);

        foreach ($manualAllocations as $doId => $allocAmount) {
            $alloc = round((float) $allocAmount, 2);
            if ($alloc <= 0 || $left <= 0) {
                continue;
            }

            $do = DeliveryOrder::query()
                ->where('id', (int) $doId)
                ->where('vehicle_id', $payment->vehicle_id)
                ->where('status', DoStatus::Active->value)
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
