<?php

namespace App\Http\Controllers;

use App\Exports\ArrayReportExport;
use App\Models\Owner;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $type = $request->input('type', 'do_register');
        $filters = [
            'date_from' => $request->input('date_from', now()->startOfMonth()->toDateString()),
            'time_from' => $request->input('time_from'),
            'date_to' => $request->input('date_to', now()->toDateString()),
            'time_to' => $request->input('time_to'),
            'owner_id' => $request->input('owner_id'),
            'vehicle_id' => $request->input('vehicle_id'),
            'mode' => $request->input('mode'),
            'search' => $request->input('search'),
        ];

        $report = $this->reports->build($type, $filters, false);
        $types = ReportService::TYPES;
        $owners = Owner::query()->orderBy('name')->get(['id', 'name', 'mobile']);
        $vehicles = Vehicle::query()->orderBy('code')->get(['id', 'code', 'number', 'owner_id']);

        return view('reports.index', compact('report', 'type', 'types', 'filters', 'owners', 'vehicles'));
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $type = $request->input('type', 'do_register');
        $format = $request->input('format', 'xlsx') === 'csv' ? 'csv' : 'xlsx';
        $filters = $request->only(['date_from', 'time_from', 'date_to', 'time_to', 'owner_id', 'vehicle_id', 'mode', 'search']);

        $report = $this->reports->build($type, $filters, true);
        $filename = "{$type}-".now()->format('Ymd-His').".{$format}";

        return Excel::download(
            new ArrayReportExport($report['headings'], $report['rows'], $report['totals'], $report['opening_summary'] ?? []),
            $filename
        );
    }

    public function exportPdf(Request $request): Response
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $type = $request->input('type', 'do_register');
        $filters = $request->only(['date_from', 'time_from', 'date_to', 'time_to', 'owner_id', 'vehicle_id', 'mode', 'search']);

        $report = $this->reports->build($type, $filters, true);
        $settings = Setting::allAsMap();

        return Pdf::loadView('reports.pdf', compact('report', 'filters', 'settings'))
            ->setPaper('a4', 'landscape')
            ->download("{$type}-".now()->format('Ymd-His').'.pdf');
    }
}
