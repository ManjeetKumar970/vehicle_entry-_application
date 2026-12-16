<?php

namespace App\Http\Controllers;

use App\Http\Requests\Dos\StoreDoRequest;
use App\Http\Requests\Dos\UpdateDoRequest;
use App\Models\DeliveryOrder;
use App\Models\Owner;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\RateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeliveryOrderController extends Controller
{
    public function __construct(
        private readonly DoService $dos,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DeliveryOrder::class);

        $search = trim((string) $request->input('search'));
        $dateFrom = $request->input('date_from');
        $timeFrom = $request->input('time_from');
        $dateTo = $request->input('date_to');
        $timeTo = $request->input('time_to');
        $mode = $request->input('mode');
        $status = $request->input('status');

        $fromAt = $dateFrom ? "{$dateFrom} ".($timeFrom ?: '00:00').':00' : null;
        $toAt = $dateTo ? "{$dateTo} ".($timeTo ?: '23:59').':59' : null;

        $deliveryOrders = DeliveryOrder::query()
            ->with(['vehicle', 'owner', 'allocations', 'creator'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('do_no', 'like', "%{$search}%")
                        ->orWhere('vehicle_code', 'like', "%{$search}%")
                        ->orWhere('vehicle_number', 'like', "%{$search}%")
                        ->orWhere('owner_name', 'like', "%{$search}%")
                        ->orWhere('party_name', 'like', "%{$search}%")
                        ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fromAt, fn ($q) => $q->where('do_at', '>=', $fromAt))
            ->when($toAt, fn ($q) => $q->where('do_at', '<=', $toAt))
            ->when(! $fromAt && $timeFrom, fn ($q) => $q->where('do_time', '>=', "{$timeFrom}:00"))
            ->when(! $toAt && $timeTo, fn ($q) => $q->where('do_time', '<=', "{$timeTo}:59"))
            ->when($mode, fn ($q) => $q->where('payment_mode', $mode))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('do_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('dos.index', compact('deliveryOrders', 'search', 'dateFrom', 'timeFrom', 'dateTo', 'timeTo', 'mode', 'status'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', DeliveryOrder::class);

        $selectedVehicle = $request->filled('vehicle_id')
            ? Vehicle::query()->find((int) $request->input('vehicle_id'))
            : null;
        $vehicles = Vehicle::active()
            ->with('owner')
            ->orderBy('code')
            ->get(['id', 'code', 'number', 'tyre', 'type', 'owner_id', 'owner_name', 'driver_name', 'mobile', 'credit_limit']);
        $owners = Owner::query()->active()->orderBy('name')->get(['id', 'name', 'mobile']);
        $tyres = app(RateService::class)->availableTyres();
        $idempotencyKey = (string) Str::uuid();
        $defaultPlace = (string) Setting::getValue('default_loading_place', 'Ganga Ghat No.-24F, Fatuha');
        $defaultMaterial = (string) Setting::getValue('default_material', 'Sand (बालू)');

        return view('dos.create', compact('vehicles', 'owners', 'tyres', 'selectedVehicle', 'idempotencyKey', 'defaultPlace', 'defaultMaterial'));
    }

    public function store(StoreDoRequest $request): RedirectResponse
    {
        Gate::authorize('create', DeliveryOrder::class);

        $do = $this->dos->create($request->validated(), $request->user());

        return redirect()->route('dos.receipt', $do)
            ->with('success', "DO {$do->do_no} created successfully.");
    }

    public function edit(DeliveryOrder $do): View
    {
        Gate::authorize('update', $do);

        $vehicles = Vehicle::query()->orderBy('code')->get(['id', 'code', 'number', 'tyre', 'type', 'owner_id', 'owner_name', 'driver_name', 'mobile']);
        $owners = Owner::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $do->owner_id))
            ->orderBy('name')
            ->get(['id', 'name', 'mobile']);

        return view('dos.edit', compact('do', 'vehicles', 'owners'));
    }

    public function update(UpdateDoRequest $request, DeliveryOrder $do): RedirectResponse
    {
        Gate::authorize('update', $do);

        $updated = $this->dos->update($do, $request->validated(), $request->user());

        return redirect()->route('dos.receipt', $updated)
            ->with('success', "DO {$updated->do_no} updated.");
    }

    public function cancel(Request $request, DeliveryOrder $do): RedirectResponse
    {
        Gate::authorize('cancel', $do);

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $this->dos->cancel($do, $validated['cancel_reason'], $request->user());

        return back()->with('success', "DO {$do->do_no} cancelled and load sequences recalculated.");
    }

    public function receipt(Request $request, DeliveryOrder $do): View
    {
        Gate::authorize('view', $do);

        $do->load(['vehicle', 'creator', 'allocations.payment']);
        $format = $request->input('format', 'a4');
        $settings = Setting::allAsMap();

        return view('dos.receipt', compact('do', 'format', 'settings'));
    }

    public function pdf(DeliveryOrder $do): Response
    {
        Gate::authorize('view', $do);

        $do->load(['vehicle', 'creator', 'allocations.payment']);
        $settings = Setting::allAsMap();

        $pdf = Pdf::loadView('dos.pdf', compact('do', 'settings'))
            ->setPaper('a4');

        return $pdf->download("{$do->do_no}.pdf");
    }
}
