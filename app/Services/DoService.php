<?php

namespace App\Services;

use App\Enums\DoStatus;
use App\Enums\LoadClass;
use App\Enums\PaymentMode;
use App\Enums\VehicleStatus;
use App\Models\DayLock;
use App\Models\DeliveryOrder;
use App\Models\Owner;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoService
{
    public function __construct(
        private readonly NumberSequenceService $sequences,
        private readonly RateService $rates,
        private readonly PaymentAllocationService $allocations,
    ) {}

    public function rotationHours(): int
    {
        return max(1, (int) Setting::getValue('do_rotation_hours', 24));
    }

    /**
     * Compute load class, trip number, rotation cycle, elapsed hours, and applicable rate.
     */
    public function previewLoad(Vehicle $vehicle, string $date, ?string $time = null, ?int $excludeDoId = null): array
    {
        $targetAt = $this->parseDateTime($date, $time ?: now()->format('H:i:s'));
        $rotationHours = $this->rotationHours();

        $priorDos = DeliveryOrder::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('status', DoStatus::Active->value)
            ->when($excludeDoId, fn ($q) => $q->where('id', '!=', $excludeDoId))
            ->where(function ($q) use ($targetAt) {
                $q->where('do_at', '<=', $targetAt->format('Y-m-d H:i:s'))
                    ->orWhere(function ($sub) use ($targetAt) {
                        $sub->whereNull('do_at')->whereDate('do_date', '<=', $targetAt->toDateString());
                    });
            })
            ->orderBy('do_at')
            ->orderBy('do_date')
            ->orderBy('do_time')
            ->orderBy('id')
            ->get();

        $state = null;
        foreach ($priorDos as $prior) {
            $priorAt = $prior->do_at ?? $this->parseDateTime($prior->do_date->toDateString(), $prior->do_time);
            $state = $this->stepRotationState($state, $priorAt, $rotationHours);
        }

        $next = $this->stepRotationState($state, $targetAt, $rotationHours);
        $isPrepaid = $vehicle->isPrepaidMode();
        $prepaidTotal = (int) $vehicle->prepaid_trips_total;
        $prepaidUsed = (int) $vehicle->prepaid_trips_used;
        $prepaidRemaining = $vehicle->prepaidTripsRemaining();
        $prepaidExpired = $isPrepaid
            && $vehicle->prepaid_valid_until !== null
            && $date > $vehicle->prepaid_valid_until->toDateString();
        $prepaidExhausted = $isPrepaid && ($prepaidRemaining <= 0 || $prepaidExpired);

        if ($isPrepaid) {
            $amount = 0.00;
        } else {
            $rate = $this->rates->forTyre((int) $vehicle->tyre, $date);
            $amount = $next['load_class'] === LoadClass::First
                ? (float) $rate->first_load_rate
                : (float) $rate->second_load_rate;
        }

        $remainingHours = round(max(0, $targetAt->diffInMinutes($next['rotation_expires_at'], false) / 60), 2);
        $gap = $next['hours_since_last_do'];

        $nextTripLabel = DeliveryOrder::formatOrdinalTrip((int) $next['load_sequence']);

        if ($isPrepaid) {
            if ($prepaidExpired) {
                $hint = "BLOCKED: Prepaid contract expired on {$vehicle->prepaid_valid_until->format('d-m-Y')}. Renew or switch to Standard.";
            } elseif ($prepaidRemaining <= 0) {
                $hint = "BLOCKED: Prepaid Trips Exhausted ({$prepaidUsed} / {$prepaidTotal} used, 0 remaining). Add/renew trips first.";
            } else {
                $nextIdx = $prepaidUsed + 1;
                $afterRem = $prepaidRemaining - 1;
                $gapText = $gap !== null ? " • {$gap}h since last DO" : '';
                $hint = "Prepaid Contract Trip {$nextIdx} of {$prepaidTotal} ({$afterRem} remaining after this DO{$gapText}) — ₹0 on DO";
            }
        } elseif ($next['trip_no'] === 1) {
            $hint = '1st Trip (Rotation #1) — First Load Rate ₹'.number_format($amount, 0)." ({$rotationHours}h window starts now)";
        } elseif ($next['load_class'] === LoadClass::Second) {
            $hint = "{$nextTripLabel} (Total Trip #{$next['trip_no']}, Rotation #{$next['rotation_no']}) — {$gap}h since last DO (≤ {$rotationHours}h) → Less Rate ₹".number_format($amount, 0).' लागू';
        } else {
            $hint = "1st Trip (New Rotation #{$next['rotation_no']}, Total Trip #{$next['trip_no']}) — {$gap}h elapsed (> {$rotationHours}h limit) → Full First Rate ₹".number_format($amount, 0).' लागू';
        }

        $recentTrips = DeliveryOrder::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('status', DoStatus::Active->value)
            ->when($excludeDoId, fn ($q) => $q->where('id', '!=', $excludeDoId))
            ->orderByDesc('do_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (DeliveryOrder $d) => [
                'id' => $d->id,
                'do_no' => $d->do_no,
                'do_date' => $d->do_date->format('d-m-Y'),
                'do_time' => substr((string) $d->do_time, 0, 5),
                'trip_no' => $d->trip_no,
                'trip_label' => $d->tripLabel(),
                'rotation_no' => $d->rotation_no,
                'load_class' => $d->load_class->value,
                'load_sequence' => $d->load_sequence,
                'hours_since_last_do' => $d->hours_since_last_do,
                'material' => $d->material,
                'amount' => (float) $d->amount,
                'payment_mode' => $d->payment_mode->value,
            ])
            ->values();

        return [
            'load_class' => $next['load_class']->value,
            'load_sequence' => $next['load_sequence'],
            'trip_label' => $nextTripLabel,
            'trip_no' => $next['trip_no'],
            'rotation_no' => $next['rotation_no'],
            'hours_since_last_do' => $next['hours_since_last_do'],
            'rotation_started_at' => $next['rotation_started_at']->format('d-m-Y H:i'),
            'rotation_expires_at' => $next['rotation_expires_at']->format('d-m-Y H:i'),
            'remaining_hours' => $remainingHours,
            'rotation_hours' => $rotationHours,
            'active_count' => $next['load_sequence'] - 1,
            'amount' => round($amount, 2),
            'tyre' => (int) $vehicle->tyre,
            'hint' => $hint,
            'recent_trips' => $recentTrips,
            'is_prepaid' => $isPrepaid,
            'prepaid_total' => $prepaidTotal,
            'prepaid_used' => $prepaidUsed,
            'prepaid_remaining' => $prepaidRemaining,
            'prepaid_exhausted' => $prepaidExhausted,
            'prepaid_valid_until' => $vehicle->prepaid_valid_until?->format('d-m-Y'),
        ];
    }

    public function create(array $data, User $actor): DeliveryOrder
    {
        if (! empty($data['idempotency_key'])) {
            $existing = DeliveryOrder::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        if (DayLock::isDateLocked($data['do_date'])) {
            throw ValidationException::withMessages([
                'do_date' => 'यह तिथि लॉक है (Day Locked) — नया DO नहीं बनाया जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($data, $actor) {
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);

            if ($vehicle->status === VehicleStatus::Blocked && ! $actor->isAdmin()) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'यह गाड़ी ब्लॉक (Blocked) है — केवल Admin ही नया DO बना सकता है।',
                ]);
            }

            $doAt = $this->parseDateTime($data['do_date'], $data['do_time']);
            $preview = $this->previewLoad($vehicle, $data['do_date'], $data['do_time']);

            $isPrepaidTrip = false;
            $prepaidIndex = null;
            $prepaidRemAfter = null;

            if ($vehicle->isPrepaidMode()) {
                if ($vehicle->prepaid_valid_until && $data['do_date'] > $vehicle->prepaid_valid_until->toDateString()) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => "इस गाड़ी का प्रीपेड कॉन्ट्रैक्ट {$vehicle->prepaid_valid_until->format('d-m-Y')} को समाप्त हो चुका है। कृपया नवीनीकरण करें।",
                    ]);
                }

                $remaining = $vehicle->prepaidTripsRemaining();
                if ($remaining <= 0) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => "इस गाड़ी के सभी {$vehicle->prepaid_trips_total} प्रीपेड ट्रिप समाप्त हो चुके हैं (0 शेष)। नया DO बनाने से पहले ट्रिप जोड़ें।",
                    ]);
                }

                $isPrepaidTrip = true;
                $prepaidIndex = (int) $vehicle->prepaid_trips_used + 1;
                $prepaidRemAfter = $remaining - 1;
                $finalAmount = 0.00;
                $computedAmount = 0.00;
                $amountOverridden = false;
                $overrideReason = null;
                $pay = [
                    'payment_mode' => PaymentMode::Prepaid,
                    'cash_amount' => 0.00,
                    'online_amount' => 0.00,
                    'online_reference' => null,
                    'received_amount' => 0.00,
                ];
            } else {
                $computedAmount = (float) $preview['amount'];
                $finalAmount = $computedAmount;
                $amountOverridden = false;
                $overrideReason = null;

                if (
                    isset($data['amount']) &&
                    round((float) $data['amount'], 2) !== round($computedAmount, 2)
                ) {
                    if (! $actor->can('do.override_amount')) {
                        throw ValidationException::withMessages([
                            'amount' => 'आपको DO राशि बदलने (Override Amount) का अधिकार नहीं है।',
                        ]);
                    }

                    $finalAmount = round((float) $data['amount'], 2);
                    $amountOverridden = true;
                    $overrideReason = trim((string) ($data['override_reason'] ?? '')) ?: 'Manual rate override';
                }

                $pay = $this->resolvePaymentBreakdown($data, $finalAmount);
            }

            $doNo = $data['do_no'] ?? $this->sequences->nextDoNumber($data['do_date']);
            $rotationHours = $this->rotationHours();
            $startedAt = Carbon::createFromFormat('d-m-Y H:i', $preview['rotation_started_at']);
            $owner = $this->resolveDoOwner($data, $vehicle);
            $this->ensureOwnerCreditLimit($owner, $finalAmount, (float) $pay['received_amount'], $isPrepaidTrip);
            $resolvedOwnerName = $owner?->name ?? $vehicle->owner_name;

            $do = DeliveryOrder::create([
                'do_no' => $doNo,
                'do_date' => $data['do_date'],
                'do_time' => $doAt->format('H:i:s'),
                'do_at' => $doAt,
                'vehicle_id' => $vehicle->id,
                'vehicle_code' => $vehicle->code,
                'vehicle_number' => $vehicle->number,
                'tyre' => $vehicle->tyre,
                'vehicle_type' => $vehicle->type,
                'owner_id' => $owner?->id,
                'owner_name' => $resolvedOwnerName,
                'driver_name' => $data['driver_name'] ?? $vehicle->driver_name,
                'mobile' => $data['mobile'] ?? $vehicle->mobile,
                'load_class' => $preview['load_class'],
                'load_sequence' => $preview['load_sequence'],
                'trip_no' => $preview['trip_no'],
                'rotation_no' => $preview['rotation_no'],
                'hours_since_last_do' => $preview['hours_since_last_do'],
                'rotation_started_at' => $startedAt,
                'rotation_expires_at' => $startedAt->copy()->addHours($rotationHours),
                'is_prepaid_trip' => $isPrepaidTrip,
                'prepaid_trip_index' => $prepaidIndex,
                'prepaid_trips_remaining' => $prepaidRemAfter,
                'amount' => $finalAmount,
                'payment_mode' => $pay['payment_mode']->value,
                'cash_amount' => $pay['cash_amount'],
                'online_amount' => $pay['online_amount'],
                'online_reference' => $pay['online_reference'],
                'received_amount' => $pay['received_amount'],
                'loading_place' => $data['loading_place'] ?? null,
                'party_name' => $data['party_name'] ?? $resolvedOwnerName,
                'material' => $data['material'] ?? null,
                'quantity' => $data['quantity'] ?? null,
                'unit' => $data['unit'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => DoStatus::Active->value,
                'amount_overridden' => $amountOverridden,
                'override_reason' => $overrideReason,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'created_by' => $actor->id,
            ]);

            if ($isPrepaidTrip) {
                $vehicle->increment('prepaid_trips_used');
            }

            if ($amountOverridden) {
                activity('dos')
                    ->causedBy($actor)
                    ->performedOn($do)
                    ->withProperties([
                        'computed_amount' => $computedAmount,
                        'overridden_amount' => $finalAmount,
                        'reason' => $overrideReason,
                    ])
                    ->event('amount_overridden')
                    ->log("DO {$do->do_no} amount overridden from {$computedAmount} to {$finalAmount}");
            }

            // If a backdated DO was inserted out of chronological order, normalize all trips for this vehicle.
            $hasLater = DeliveryOrder::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('status', DoStatus::Active->value)
                ->where('do_at', '>', $doAt->format('Y-m-d H:i:s'))
                ->exists();

            if ($hasLater) {
                $this->recalculateVehicleRotations($vehicle->id);
            }

            $this->allocations->applyAdvanceToDeliveryOrder($do->fresh());

            return $do->fresh(['vehicle', 'allocations']);
        });
    }

    public function update(DeliveryOrder $do, array $data, User $actor): DeliveryOrder
    {
        if ($do->status === DoStatus::Cancelled) {
            throw ValidationException::withMessages([
                'status' => 'रद्द किए गए DO को बदला नहीं जा सकता।',
            ]);
        }

        if (DayLock::isDateLocked($do->do_date->toDateString()) || DayLock::isDateLocked($data['do_date'])) {
            throw ValidationException::withMessages([
                'do_date' => 'लॉक की गई तिथि का DO बदला नहीं जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($do, $data, $actor) {
            $oldVehicleId = $do->vehicle_id;
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);
            $doAt = $this->parseDateTime($data['do_date'], $data['do_time']);

            $newAmount = (float) $do->amount;
            $amountOverridden = $do->amount_overridden;
            $overrideReason = $do->override_reason;

            if (isset($data['amount']) && round((float) $data['amount'], 2) !== round((float) $do->amount, 2)) {
                if (! $actor->can('do.override_amount')) {
                    throw ValidationException::withMessages([
                        'amount' => 'आपको DO राशि बदलने का अधिकार नहीं है।',
                    ]);
                }
                $newAmount = round((float) $data['amount'], 2);
                $amountOverridden = true;
                $overrideReason = trim((string) ($data['override_reason'] ?? '')) ?: 'Edited rate override';
            }

            $pay = $do->is_prepaid_trip
                ? [
                    'payment_mode' => PaymentMode::Prepaid,
                    'cash_amount' => 0.00,
                    'online_amount' => 0.00,
                    'online_reference' => null,
                    'received_amount' => 0.00,
                ]
                : $this->resolvePaymentBreakdown($data, $newAmount);

            $owner = $this->resolveDoOwner($data, $vehicle);
            $oldCredit = ($do->owner_id === $owner?->id && $do->status === DoStatus::Active)
                ? max(0.0, round((float) $do->amount - (float) $do->received_amount, 2))
                : 0.0;
            $this->ensureOwnerCreditLimit($owner, $newAmount, (float) $pay['received_amount'], $do->is_prepaid_trip, $oldCredit);
            $resolvedOwnerName = $owner?->name ?? $vehicle->owner_name;

            $do->update([
                'do_date' => $data['do_date'],
                'do_time' => $doAt->format('H:i:s'),
                'do_at' => $doAt,
                'vehicle_id' => $vehicle->id,
                'vehicle_code' => $vehicle->code,
                'vehicle_number' => $vehicle->number,
                'tyre' => $vehicle->tyre,
                'vehicle_type' => $vehicle->type,
                'owner_id' => $owner?->id,
                'owner_name' => $resolvedOwnerName,
                'driver_name' => $data['driver_name'] ?? $vehicle->driver_name,
                'mobile' => $data['mobile'] ?? $vehicle->mobile,
                'amount' => $newAmount,
                'payment_mode' => $pay['payment_mode']->value,
                'cash_amount' => $pay['cash_amount'],
                'online_amount' => $pay['online_amount'],
                'online_reference' => $pay['online_reference'],
                'received_amount' => $pay['received_amount'],
                'loading_place' => $data['loading_place'] ?? null,
                'party_name' => $data['party_name'] ?? $resolvedOwnerName,
                'material' => $data['material'] ?? null,
                'quantity' => $data['quantity'] ?? null,
                'unit' => $data['unit'] ?? null,
                'note' => $data['note'] ?? null,
                'amount_overridden' => $amountOverridden,
                'override_reason' => $overrideReason,
            ]);

            $this->recalculateVehicleRotations($oldVehicleId);
            if ($oldVehicleId !== $vehicle->id) {
                $this->recalculateVehicleRotations($vehicle->id);
            }

            $this->allocations->reallocateVehicle($oldVehicleId);
            if ($oldVehicleId !== $vehicle->id) {
                $this->allocations->reallocateVehicle($vehicle->id);
            }

            return $do->fresh(['vehicle', 'allocations']);
        });
    }

    public function cancel(DeliveryOrder $do, string $reason, User $actor): DeliveryOrder
    {
        if ($do->status === DoStatus::Cancelled) {
            return $do;
        }

        if (DayLock::isDateLocked($do->do_date->toDateString())) {
            throw ValidationException::withMessages([
                'do_date' => 'लॉक की गई तिथि का DO रद्द नहीं किया जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($do, $reason, $actor) {
            $do->update([
                'status' => DoStatus::Cancelled->value,
                'cancel_reason' => $reason,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
            ]);

            activity('dos')
                ->causedBy($actor)
                ->performedOn($do)
                ->withProperties(['reason' => $reason])
                ->event('cancelled')
                ->log("DO {$do->do_no} cancelled: {$reason}");

            if ($do->is_prepaid_trip) {
                $v = Vehicle::query()->lockForUpdate()->find($do->vehicle_id);
                if ($v && $v->prepaid_trips_used > 0) {
                    $v->decrement('prepaid_trips_used');
                }
            }

            $this->recalculateVehicleRotations($do->vehicle_id);
            $this->allocations->reallocateVehicle($do->vehicle_id);

            return $do->fresh();
        });
    }

    /**
     * Walk all active DOs of a vehicle chronologically to assign trip numbers,
     * 24-hour rotation windows, load classes, elapsed hours, and non-overridden rates.
     */
    public function recalculateVehicleRotations(int $vehicleId): void
    {
        $rotationHours = $this->rotationHours();

        $activeDos = DeliveryOrder::query()
            ->where('vehicle_id', $vehicleId)
            ->where('status', DoStatus::Active->value)
            ->orderBy('do_at')
            ->orderBy('do_date')
            ->orderBy('do_time')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $state = null;

        foreach ($activeDos as $item) {
            $itemAt = $item->do_at ?? $this->parseDateTime($item->do_date->toDateString(), $item->do_time);
            $state = $this->stepRotationState($state, $itemAt, $rotationHours);

            $updates = [
                'do_at' => $itemAt,
                'trip_no' => $state['trip_no'],
                'rotation_no' => $state['rotation_no'],
                'load_sequence' => $state['load_sequence'],
                'load_class' => $state['load_class']->value,
                'hours_since_last_do' => $state['hours_since_last_do'],
                'rotation_started_at' => $state['rotation_started_at'],
                'rotation_expires_at' => $state['rotation_expires_at'],
            ];

            if (! $item->amount_overridden && ! $item->is_prepaid_trip) {
                $rate = $this->rates->forTyre((int) $item->tyre, $item->do_date->toDateString());
                $newAmount = $state['load_class'] === LoadClass::First
                    ? (float) $rate->first_load_rate
                    : (float) $rate->second_load_rate;
                $updates['amount'] = round($newAmount, 2);

                if ((float) $item->received_amount > $newAmount) {
                    $cappedCash = min((float) $item->cash_amount, $newAmount);
                    $cappedOnline = max(0.00, round(min((float) $item->online_amount, $newAmount - $cappedCash), 2));
                    $updates['cash_amount'] = round($cappedCash, 2);
                    $updates['online_amount'] = round($cappedOnline, 2);
                    $updates['received_amount'] = round($cappedCash + $cappedOnline, 2);
                }
            }

            $item->update($updates);
        }
    }

    private function stepRotationState(?array $prev, Carbon $currentAt, int $rotationHours): array
    {
        if ($prev === null) {
            return [
                'trip_no' => 1,
                'rotation_no' => 1,
                'load_sequence' => 1,
                'load_class' => LoadClass::First,
                'hours_since_last_do' => null,
                'rotation_started_at' => $currentAt->copy(),
                'rotation_expires_at' => $currentAt->copy()->addHours($rotationHours),
                'last_do_at' => $currentAt->copy(),
            ];
        }

        $hoursSinceLast = round($prev['last_do_at']->diffInMinutes($currentAt) / 60, 2);
        $hoursFromCycleStart = $prev['rotation_started_at']->diffInMinutes($currentAt) / 60;

        if ($hoursFromCycleStart <= $rotationHours) {
            return [
                'trip_no' => $prev['trip_no'] + 1,
                'rotation_no' => $prev['rotation_no'],
                'load_sequence' => $prev['load_sequence'] + 1,
                'load_class' => LoadClass::Second,
                'hours_since_last_do' => $hoursSinceLast,
                'rotation_started_at' => $prev['rotation_started_at']->copy(),
                'rotation_expires_at' => $prev['rotation_expires_at']->copy(),
                'last_do_at' => $currentAt->copy(),
            ];
        }

        return [
            'trip_no' => $prev['trip_no'] + 1,
            'rotation_no' => $prev['rotation_no'] + 1,
            'load_sequence' => 1,
            'load_class' => LoadClass::First,
            'hours_since_last_do' => $hoursSinceLast,
            'rotation_started_at' => $currentAt->copy(),
            'rotation_expires_at' => $currentAt->copy()->addHours($rotationHours),
            'last_do_at' => $currentAt->copy(),
        ];
    }

    /**
     * Resolve cash, online, credit split and canonical payment_mode for a DO.
     *
     * @return array{
     *   payment_mode: PaymentMode,
     *   cash_amount: float,
     *   online_amount: float,
     *   online_reference: ?string,
     *   received_amount: float
     * }
     */
    private function resolvePaymentBreakdown(array $data, float $finalAmount): array
    {
        $requestedMode = PaymentMode::from($data['payment_mode']);
        if ($requestedMode === PaymentMode::Prepaid) {
            $requestedMode = PaymentMode::Cash;
        }

        $onlineRef = trim((string) ($data['online_reference'] ?? '')) ?: null;
        $hasSplitInputs = (array_key_exists('cash_amount', $data) && $data['cash_amount'] !== null && $data['cash_amount'] !== '')
            || (array_key_exists('online_amount', $data) && $data['online_amount'] !== null && $data['online_amount'] !== '');

        if ($hasSplitInputs) {
            $cash = round((float) ($data['cash_amount'] ?? 0), 2);
            $online = round((float) ($data['online_amount'] ?? 0), 2);

            if ($cash < 0 || $online < 0 || round($cash + $online, 2) > $finalAmount) {
                throw ValidationException::withMessages([
                    'received_amount' => 'नकद और ऑनलाइन का योग कुल DO राशि से अधिक नहीं हो सकता।',
                ]);
            }

            $received = round($cash + $online, 2);

            if ($cash === 0.0 && $online === 0.0) {
                $mode = PaymentMode::Credit;
            } elseif ($cash > 0.0 && $online === 0.0 && $received === $finalAmount) {
                $mode = PaymentMode::Cash;
            } elseif ($online > 0.0 && $cash === 0.0 && $received === $finalAmount) {
                $mode = PaymentMode::Online;
            } else {
                $mode = PaymentMode::Split;
            }

            return [
                'payment_mode' => $mode,
                'cash_amount' => $cash,
                'online_amount' => $online,
                'online_reference' => $online > 0 ? $onlineRef : null,
                'received_amount' => $received,
            ];
        }

        if ($requestedMode === PaymentMode::Credit) {
            return [
                'payment_mode' => PaymentMode::Credit,
                'cash_amount' => 0.00,
                'online_amount' => 0.00,
                'online_reference' => null,
                'received_amount' => 0.00,
            ];
        }

        $received = isset($data['received_amount']) && $data['received_amount'] !== ''
            ? round((float) $data['received_amount'], 2)
            : $finalAmount;

        if ($received < 0 || $received > $finalAmount) {
            throw ValidationException::withMessages([
                'received_amount' => 'प्राप्त राशि 0 और कुल राशि के बीच होनी चाहिए।',
            ]);
        }

        if ($requestedMode === PaymentMode::Online) {
            $mode = ($received > 0 && $received < $finalAmount)
                ? PaymentMode::Split
                : ($received === 0.0 ? PaymentMode::Credit : PaymentMode::Online);

            return [
                'payment_mode' => $mode,
                'cash_amount' => 0.00,
                'online_amount' => $received,
                'online_reference' => $received > 0 ? $onlineRef : null,
                'received_amount' => $received,
            ];
        }

        return [
            'payment_mode' => $requestedMode === PaymentMode::Split
                ? ($received === 0.0 ? PaymentMode::Credit : PaymentMode::Split)
                : PaymentMode::Cash,
            'cash_amount' => $received,
            'online_amount' => 0.00,
            'online_reference' => null,
            'received_amount' => $received,
        ];
    }

    private function parseDateTime(string $date, ?string $time = null): Carbon
    {
        $cleanTime = trim((string) ($time ?: '00:00:00'));
        if (strlen($cleanTime) === 5) {
            $cleanTime .= ':00';
        }

        return Carbon::parse("{$date} {$cleanTime}");
    }

    private function resolveDoOwner(array $data, Vehicle $vehicle): ?Owner
    {
        $ownerId = $vehicle->owner_id ?: (! empty($data['owner_id']) ? (int) $data['owner_id'] : null);
        if (! $ownerId) {
            return null;
        }

        $owner = Owner::query()->find($ownerId);
        if (! $owner) {
            return null;
        }

        if ($vehicle->owner_id === null) {
            $vehicle->update([
                'owner_id' => $owner->id,
                'owner_name' => $owner->name,
            ]);
        }

        return $owner;
    }

    private function ensureOwnerCreditLimit(
        ?Owner $owner,
        float $doAmount,
        float $receivedAmount,
        bool $isPrepaidTrip,
        float $existingDoCredit = 0.0
    ): void {
        if ($isPrepaidTrip || ! $owner || $owner->credit_limit === null) {
            return;
        }

        $newCredit = max(0.0, round($doAmount - $receivedAmount, 2));
        if ($newCredit <= 0.0) {
            return;
        }

        $currentOutstanding = max(0.0, round($owner->currentOutstanding() - $existingDoCredit, 2));
        $limit = round((float) $owner->credit_limit, 2);

        if (round($currentOutstanding + $newCredit, 2) > $limit) {
            throw ValidationException::withMessages([
                'payment_mode' => "मालिक ({$owner->name}) की क्रेडिट लिमिट (₹".number_format($limit, 2).') पार हो रही है! वर्तमान बकाया: ₹'.number_format($currentOutstanding, 2).', नया उधार: ₹'.number_format($newCredit, 2).'। कृपया नकद/ऑनलाइन भुगतान करें या पहले बकाया जमा करें।',
            ]);
        }
    }
}
