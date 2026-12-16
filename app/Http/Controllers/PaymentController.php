<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payments\StorePaymentRequest;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\PaymentAllocationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentAllocationService $allocations,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $search = trim((string) $request->input('search'));
        $vehicleId = $request->input('vehicle_id');
        $ownerId = $request->input('owner_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $payments = Payment::query()
            ->with(['vehicle.owner', 'owner', 'allocations.deliveryOrder', 'creator'])
            ->when($search !== '', fn ($q) => $q->where('receipt_no', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%"))
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', (int) $vehicleId))
            ->when($ownerId, function ($q) use ($ownerId): void {
                $oid = (int) $ownerId;
                $q->where(fn ($sub) => $sub->where('owner_id', $oid)->orWhereHas('vehicle', fn ($vq) => $vq->where('owner_id', $oid)));
            })
            ->when($dateFrom, fn ($q) => $q->whereDate('pay_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('pay_date', '<=', $dateTo))
            ->orderByDesc('pay_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $vehicles = Vehicle::query()->orderBy('code')->get(['id', 'code', 'number', 'owner_id', 'owner_name']);
        $owners = Owner::query()->orderBy('name')->get(['id', 'name', 'mobile']);

        return view('payments.index', compact('payments', 'vehicles', 'owners', 'search', 'vehicleId', 'ownerId', 'dateFrom', 'dateTo'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Payment::class);

        $vehicles = Vehicle::query()
            ->with('owner:id,name,mobile')
            ->orderBy('code')
            ->get(['id', 'code', 'number', 'tyre', 'owner_id', 'owner_name']);
        $owners = Owner::query()
            ->withCount('vehicles')
            ->orderBy('name')
            ->get(['id', 'name', 'mobile', 'opening_balance']);
        $selectedVehicleId = $request->input('vehicle_id');
        $selectedOwnerId = $request->input('owner_id');

        return view('payments.create', compact('vehicles', 'owners', 'selectedVehicleId', 'selectedOwnerId'));
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Payment::class);

        $payment = $this->allocations->createPayment($request->validated(), $request->user());

        return redirect()->route('payments.receipt', $payment)
            ->with('success', "Payment {$payment->receipt_no} recorded and allocated FIFO.");
    }

    public function edit(Payment $payment): View
    {
        Gate::authorize('update', $payment);

        $vehicles = Vehicle::query()
            ->with('owner:id,name,mobile')
            ->orderBy('code')
            ->get(['id', 'code', 'number', 'tyre', 'owner_id', 'owner_name']);
        $owners = Owner::query()
            ->withCount('vehicles')
            ->orderBy('name')
            ->get(['id', 'name', 'mobile', 'opening_balance']);

        return view('payments.edit', compact('payment', 'vehicles', 'owners'));
    }

    public function update(StorePaymentRequest $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('update', $payment);

        $updated = $this->allocations->updatePayment($payment, $request->validated(), $request->user());

        return redirect()->route('payments.receipt', $updated)
            ->with('success', "Payment {$updated->receipt_no} updated and allocations rebuilt.");
    }

    public function destroy(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('delete', $payment);

        $receiptNo = $payment->receipt_no;
        $this->allocations->deletePayment($payment, $request->user());

        return redirect()->route('payments.index')
            ->with('success', "Payment {$receiptNo} deleted and vehicle allocations reversed.");
    }

    public function receipt(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->load(['vehicle.owner', 'owner', 'allocations.deliveryOrder', 'creator']);
        $settings = Setting::allAsMap();

        return view('payments.receipt', compact('payment', 'settings'));
    }

    public function pdf(Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        $payment->load(['vehicle.owner', 'owner', 'allocations.deliveryOrder', 'creator']);
        $settings = Setting::allAsMap();

        return Pdf::loadView('payments.pdf', compact('payment', 'settings'))
            ->setPaper('a4')
            ->download("{$payment->receipt_no}.pdf");
    }
}
