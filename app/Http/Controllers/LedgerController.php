<?php

namespace App\Http\Controllers;

use App\Models\Owner;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\LedgerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledger,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('ledger.view'), 403);

        $search = trim((string) $request->input('search'));
        $onlyDue = $request->boolean('only_due', false);
        $groupBy = $request->input('group', 'vehicle') === 'owner' ? 'owner' : 'vehicle';

        $outstandings = $this->ledger->vehicleOutstandings($search ?: null, $onlyDue);
        $ownerOutstandings = $this->ledger->ownerOutstandings($search ?: null, $onlyDue);

        $totals = [
            'total_do' => round((float) $outstandings->sum('total_do_amount'), 2),
            'total_cash_on_do' => round((float) $outstandings->sum('cash_on_do'), 2),
            'total_paid' => round((float) $outstandings->sum('total_paid'), 2),
            'total_outstanding' => round((float) $outstandings->sum('outstanding'), 2),
        ];

        return view('ledger.index', compact('outstandings', 'ownerOutstandings', 'totals', 'search', 'onlyDue', 'groupBy'));
    }

    public function show(Request $request, Vehicle $vehicle): View
    {
        abort_unless($request->user()->can('ledger.view'), 403);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $statement = $this->ledger->vehicleStatement($vehicle, $dateFrom, $dateTo);

        return view('ledger.show', compact('vehicle', 'statement', 'dateFrom', 'dateTo'));
    }

    public function pdf(Request $request, Vehicle $vehicle): Response
    {
        abort_unless($request->user()->can('ledger.view'), 403);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $statement = $this->ledger->vehicleStatement($vehicle, $dateFrom, $dateTo);
        $settings = Setting::allAsMap();

        return Pdf::loadView('ledger.pdf', compact('vehicle', 'statement', 'dateFrom', 'dateTo', 'settings'))
            ->setPaper('a4')
            ->download("Khata-{$vehicle->code}.pdf");
    }

    public function ownerShow(Request $request, Owner $owner): View
    {
        abort_unless($request->user()->can('ledger.view'), 403);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $statement = $this->ledger->ownerStatement($owner, $dateFrom, $dateTo);

        return view('ledger.owner-show', compact('owner', 'statement', 'dateFrom', 'dateTo'));
    }

    public function ownerPdf(Request $request, Owner $owner): Response
    {
        abort_unless($request->user()->can('ledger.view'), 403);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $statement = $this->ledger->ownerStatement($owner, $dateFrom, $dateTo);
        $settings = Setting::allAsMap();
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '-', $owner->name) ?: "owner-{$owner->id}";

        return Pdf::loadView('ledger.owner-pdf', compact('owner', 'statement', 'dateFrom', 'dateTo', 'settings'))
            ->setPaper('a4')
            ->download("Owner-Khata-{$safeName}.pdf");
    }
}
