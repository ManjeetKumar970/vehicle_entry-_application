<?php

namespace App\Http\Controllers\Api;

use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\NumberSequenceService;
use App\Services\PaymentAllocationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LookupController extends Controller
{
    public function searchVehicles(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));
        $normalizedNumber = strtoupper(preg_replace('/[\s-]+/', '', $q));

        $vehicles = Vehicle::query()
            ->with('owner')
            ->when($request->boolean('active_only'), fn ($query) => $query->active())
            ->when($q !== '', function ($query) use ($q, $normalizedNumber) {
                $query->where(function ($sub) use ($q, $normalizedNumber) {
                    $sub->where('code', 'like', "%{$q}%")
                        ->orWhere('number', 'like', "%{$q}%")
                        ->when($normalizedNumber !== '', fn ($n) => $n->orWhere('number', 'like', "%{$normalizedNumber}%"))
                        ->orWhere('owner_name', 'like', "%{$q}%")
                        ->orWhere('driver_name', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$q}%")->orWhere('mobile', 'like', "%{$q}%"));
                });
            })
            ->orderBy('code')
            ->limit(50)
            ->get([
                'id',
                'code',
                'number',
                'tyre',
                'type',
                'owner_id',
                'owner_name',
                'driver_name',
                'mobile',
                'status',
                'credit_limit',
                'billing_mode',
                'prepaid_trips_total',
                'prepaid_trips_used',
            ]);

        return response()->json($vehicles->map(fn (Vehicle $v): array => [
            'id' => $v->id,
            'code' => $v->code,
            'number' => $v->number,
            'tyre' => $v->tyre,
            'type' => $v->type,
            'owner_id' => $v->owner_id,
            'owner_name' => $v->owner?->name ?? $v->owner_name,
            'owner_mobile' => $v->owner?->mobile,
            'driver_name' => $v->driver_name,
            'mobile' => $v->mobile,
            'status' => $v->status->value,
            'credit_limit' => $v->credit_limit,
            'billing_mode' => $v->billing_mode,
            'outstanding' => $v->currentOutstanding(),
        ]));
    }

    public function searchOwners(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));

        $owners = Owner::query()
            ->active()
            ->withCount('vehicles')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhere('address', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'mobile', 'address', 'credit_limit']);

        return response()->json($owners);
    }

    public function quickStoreVehicle(Request $request, NumberSequenceService $sequences): JsonResponse
    {
        abort_unless($request->user()->can('vehicles.add') || $request->user()->can('dos.add'), 403);

        $companyId = TenantContext::id();
        $normalized = strtoupper(preg_replace('/[\s-]+/', '', (string) $request->input('number')));
        $request->merge(['number' => $normalized]);

        $rules = [
            'number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'number')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'allow_non_standard_number' => ['sometimes', 'boolean'],
            'tyre' => ['required', 'integer', 'min:4', 'max:32'],
            'type' => ['nullable', 'string', 'max:30'],
            'owner_id' => [
                'nullable',
                'integer',
                Rule::exists('owners', 'id')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'digits:10'],
            'address' => ['nullable', 'string', 'max:255'],
        ];

        if (! $request->boolean('allow_non_standard_number')) {
            $rules['number'][] = 'regex:/^[A-Z]{2}\d{1,2}[A-Z]{0,3}\d{4}$/';
        }

        $validated = $request->validate($rules, [
            'number.regex' => 'गाड़ी नंबर मानक प्रारूप (जैसे BR01AB1234) में नहीं है। Override चुनें या सही नंबर दर्ज करें।',
        ]);

        $owner = null;
        if (! empty($validated['owner_id'])) {
            $owner = Owner::query()->find((int) $validated['owner_id']);
        } elseif (! empty($validated['owner_name'])) {
            $trimmedOwner = trim((string) $validated['owner_name']);
            if ($trimmedOwner !== '') {
                $owner = Owner::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmedOwner)])
                    ->first()
                    ?? Owner::create([
                        'name' => $trimmedOwner,
                        'mobile' => $validated['mobile'] ?? null,
                        'address' => $validated['address'] ?? null,
                        'is_active' => true,
                        'created_by' => $request->user()->id,
                    ]);
            }
        }

        $vehicle = Vehicle::create([
            'code' => $sequences->nextVehicleCode(),
            'number' => $validated['number'],
            'tyre' => (int) $validated['tyre'],
            'type' => $validated['type'] ?? null,
            'owner_id' => $owner?->id,
            'owner_name' => $owner?->name ?? ($validated['owner_name'] ?? null),
            'driver_name' => $validated['driver_name'] ?? null,
            'mobile' => $validated['mobile'] ?? $owner?->mobile,
            'address' => $validated['address'] ?? $owner?->address,
            'status' => VehicleStatus::Active->value,
            'opening_balance' => 0,
            'billing_mode' => 'standard',
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'vehicle' => [
                'id' => $vehicle->id,
                'code' => $vehicle->code,
                'number' => $vehicle->number,
                'tyre' => $vehicle->tyre,
                'type' => $vehicle->type,
                'owner_id' => $vehicle->owner_id,
                'owner_name' => $owner?->name ?? $vehicle->owner_name,
                'owner_mobile' => $owner?->mobile,
                'driver_name' => $vehicle->driver_name,
                'mobile' => $vehicle->mobile,
                'status' => $vehicle->status->value,
                'credit_limit' => $vehicle->credit_limit,
                'billing_mode' => $vehicle->billing_mode,
                'outstanding' => 0.0,
            ],
            'owner' => $owner ? [
                'id' => $owner->id,
                'name' => $owner->name,
                'mobile' => $owner->mobile,
                'address' => $owner->address,
            ] : null,
        ], 201);
    }

    public function previewDo(Request $request, DoService $dos): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'date' => ['required', 'date'],
            'time' => ['nullable', 'string', 'max:10'],
            'exclude_do_id' => ['nullable', 'integer'],
        ]);

        $vehicle = Vehicle::query()->with('owner')->findOrFail((int) $validated['vehicle_id']);
        $preview = $dos->previewLoad(
            $vehicle,
            $validated['date'],
            $validated['time'] ?? null,
            ! empty($validated['exclude_do_id']) ? (int) $validated['exclude_do_id'] : null
        );

        return response()->json([
            ...$preview,
            'vehicle' => [
                'id' => $vehicle->id,
                'code' => $vehicle->code,
                'number' => $vehicle->number,
                'tyre' => $vehicle->tyre,
                'type' => $vehicle->type,
                'owner_id' => $vehicle->owner_id,
                'owner_name' => $vehicle->owner?->name ?? $vehicle->owner_name,
                'owner_mobile' => $vehicle->owner?->mobile,
                'owner_credit_limit' => $vehicle->owner?->credit_limit,
                'owner_outstanding' => $vehicle->owner ? $vehicle->owner->currentOutstanding() : null,
                'driver_name' => $vehicle->driver_name,
                'mobile' => $vehicle->mobile,
                'status' => $vehicle->status->value,
                'credit_limit' => $vehicle->credit_limit,
                'outstanding' => $vehicle->currentOutstanding(),
            ],
        ]);
    }

    public function previewPayment(Request $request, PaymentAllocationService $allocations): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['nullable', 'required_without:owner_id', 'integer', 'exists:vehicles,id'],
            'owner_id' => ['nullable', 'required_without:vehicle_id', 'integer', 'exists:owners,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        return response()->json(
            $allocations->previewAllocation(
                ! empty($validated['vehicle_id']) ? (int) $validated['vehicle_id'] : null,
                (float) ($validated['amount'] ?? 0),
                ! empty($validated['owner_id']) ? (int) $validated['owner_id'] : null,
                (float) ($validated['discount_amount'] ?? 0),
            )
        );
    }
}
