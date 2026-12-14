<?php

namespace App\Http\Controllers;

use App\Enums\DoStatus;
use App\Enums\VehicleStatus;
use App\Http\Requests\Vehicles\StoreVehicleRequest;
use App\Http\Requests\Vehicles\UpdateVehicleRequest;
use App\Models\Owner;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Services\LedgerService;
use App\Services\NumberSequenceService;
use App\Services\RateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleController extends Controller
{
    public function __construct(
        private readonly NumberSequenceService $sequences,
        private readonly RateService $rates,
        private readonly LedgerService $ledger,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Vehicle::class);

        $search = trim((string) $request->input('search'));
        $status = trim((string) $request->input('status'));

        $vehicles = Vehicle::query()
            ->with('owner')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%")
                        ->orWhere('owner_name', 'like', "%{$search}%")
                        ->orWhere('driver_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('vehicles.index', compact('vehicles', 'search', 'status'));
    }

    public function rotations(Request $request): View
    {
        Gate::authorize('viewAny', Vehicle::class);

        $search = trim((string) $request->input('search'));
        $rotationHours = max(1, (int) Setting::getValue('do_rotation_hours', 24));
        $now = now();

        $vehicles = Vehicle::query()
            ->with(['deliveryOrders' => fn ($q) => $q->where('status', DoStatus::Active->value)->orderBy('do_at')])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%")
                        ->orWhere('owner_name', 'like', "%{$search}%")
                        ->orWhere('driver_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->get()
            ->map(function (Vehicle $v) use ($now) {
                $dos = $v->deliveryOrders;
                $lastDo = $dos->last();
                $gaps = $dos->pluck('hours_since_last_do')->filter(fn ($g) => $g !== null);
                $expiresAt = $lastDo?->rotation_expires_at;
                $inWindow = $expiresAt && $now->lte($expiresAt);

                return [
                    'vehicle' => $v,
                    'total_trips' => $dos->count(),
                    'total_rotations' => (int) ($lastDo?->rotation_no ?? 0),
                    'last_do' => $lastDo,
                    'hours_since_last' => $lastDo?->do_at ? round($lastDo->do_at->diffInMinutes($now) / 60, 2) : null,
                    'avg_turnaround' => $gaps->isNotEmpty() ? round((float) $gaps->avg(), 2) : null,
                    'in_window' => $inWindow,
                    'hours_left' => $inWindow ? round($now->diffInMinutes($expiresAt) / 60, 2) : 0.0,
                    'recent_dos' => $dos->sortByDesc('do_at')->take(3)->values(),
                ];
            });

        return view('vehicles.rotations', compact('vehicles', 'search', 'rotationHours'));
    }

    public function create(): View
    {
        Gate::authorize('create', Vehicle::class);

        $tyres = $this->rates->availableTyres();
        $owners = Owner::query()->active()->orderBy('name')->get(['id', 'name', 'mobile']);

        return view('vehicles.create', compact('tyres', 'owners'));
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Vehicle::class);

        $validated = $request->validated();
        unset($validated['allow_non_standard_number']);
        $validated = $this->resolveOwnerFields($validated, $request->user());

        $vehicle = Vehicle::create([
            ...$validated,
            'code' => $this->sequences->nextVehicleCode(),
            'opening_balance' => (float) ($validated['opening_balance'] ?? 0),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', "Vehicle {$vehicle->code} ({$vehicle->number}) created.");
    }

    public function show(Vehicle $vehicle): View
    {
        Gate::authorize('view', $vehicle);

        $vehicle->load(['documents', 'owner']);
        $dos = $vehicle->deliveryOrders()->with('allocations')->orderByDesc('do_date')->orderByDesc('id')->paginate(15, ['*'], 'dos_page');
        $payments = $vehicle->payments()->with('allocations.deliveryOrder')->orderByDesc('pay_date')->orderByDesc('id')->paginate(15, ['*'], 'pay_page');
        $statement = $this->ledger->vehicleStatement($vehicle);
        $outstanding = $vehicle->currentOutstanding();
        $activeDoCount = $vehicle->deliveryOrders()->where('status', DoStatus::Active->value)->count();

        return view('vehicles.show', compact('vehicle', 'dos', 'payments', 'statement', 'outstanding', 'activeDoCount'));
    }

    public function edit(Vehicle $vehicle): View
    {
        Gate::authorize('update', $vehicle);

        $tyres = $this->rates->availableTyres();
        $owners = Owner::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $vehicle->owner_id))
            ->orderBy('name')
            ->get(['id', 'name', 'mobile']);

        return view('vehicles.edit', compact('vehicle', 'tyres', 'owners'));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle);

        $validated = $request->validated();
        unset($validated['allow_non_standard_number']);
        $validated = $this->resolveOwnerFields($validated, $request->user());

        $vehicle->update([
            ...$validated,
            'opening_balance' => (float) ($validated['opening_balance'] ?? 0),
        ]);

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', "Vehicle {$vehicle->code} updated.");
    }

    public function toggleBlock(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle);

        $newStatus = $vehicle->status === VehicleStatus::Active ? VehicleStatus::Blocked : VehicleStatus::Active;
        $vehicle->update(['status' => $newStatus->value]);

        return back()->with('success', "Vehicle {$vehicle->code} status set to {$newStatus->value}.");
    }

    public function topUpPrepaidTrips(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle);

        $validated = $request->validate([
            'add_trips' => ['required', 'integer', 'min:1', 'max:100000'],
            'contract_amount' => ['nullable', 'numeric', 'min:0'],
            'contract_paid' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $newTotal = (int) $vehicle->prepaid_trips_total + (int) $validated['add_trips'];
        $vehicle->update([
            'billing_mode' => 'prepaid_trips',
            'prepaid_trips_total' => $newTotal,
            'prepaid_contract_amount' => isset($validated['contract_amount'])
                ? round((float) $vehicle->prepaid_contract_amount + (float) $validated['contract_amount'], 2)
                : $vehicle->prepaid_contract_amount,
            'prepaid_contract_paid' => isset($validated['contract_paid'])
                ? round((float) $vehicle->prepaid_contract_paid + (float) $validated['contract_paid'], 2)
                : $vehicle->prepaid_contract_paid,
            'prepaid_valid_until' => $validated['valid_until'] ?? $vehicle->prepaid_valid_until,
            'prepaid_notes' => $validated['notes'] ?? $vehicle->prepaid_notes,
        ]);

        activity('vehicles')
            ->causedBy($request->user())
            ->performedOn($vehicle)
            ->withProperties(['added_trips' => (int) $validated['add_trips'], 'new_total' => $newTotal])
            ->event('prepaid_topup')
            ->log("Added {$validated['add_trips']} prepaid trips to {$vehicle->code} (Total: {$newTotal})");

        return back()->with('success', "Added {$validated['add_trips']} prepaid trips. Remaining: {$vehicle->prepaidTripsRemaining()}.");
    }

    public function uploadDocument(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle);

        $validated = $request->validate([
            'type' => ['required', 'in:rc,dl,photo,other'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $file = $request->file('file');
        $path = $file->store('vehicle_docs', 'local');

        $vehicle->documents()->create([
            'type' => $validated['type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'expiry_date' => $validated['expiry_date'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Document uploaded securely.');
    }

    public function downloadDocument(Vehicle $vehicle, VehicleDocument $document): StreamedResponse
    {
        Gate::authorize('view', $vehicle);
        abort_unless($document->vehicle_id === $vehicle->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('delete', $vehicle);

        if ($vehicle->deliveryOrders()->exists()) {
            return back()->with('error', 'Cannot delete vehicle with existing Delivery Orders; block it instead.');
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('success', "Vehicle {$vehicle->code} deleted.");
    }

    private function resolveOwnerFields(array $validated, User $actor): array
    {
        if (! empty($validated['owner_id'])) {
            $owner = Owner::query()->find((int) $validated['owner_id']);
            if ($owner) {
                $validated['owner_id'] = $owner->id;
                $validated['owner_name'] = $owner->name;

                return $validated;
            }
        }

        $ownerName = trim((string) ($validated['owner_name'] ?? ''));
        if ($ownerName !== '') {
            $owner = Owner::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($ownerName)])
                ->first()
                ?? Owner::create([
                    'name' => $ownerName,
                    'mobile' => $validated['mobile'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'is_active' => true,
                    'created_by' => $actor->id,
                ]);

            $validated['owner_id'] = $owner->id;
            $validated['owner_name'] = $owner->name;
        } else {
            $validated['owner_id'] = null;
        }

        return $validated;
    }
}
