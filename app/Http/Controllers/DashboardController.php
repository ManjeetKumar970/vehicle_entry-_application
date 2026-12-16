<?php

namespace App\Http\Controllers;

use App\Enums\DoStatus;
use App\Enums\VehicleStatus;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Services\LedgerService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LedgerService $ledger): View
    {
        abort_unless($request->user()->can('dashboard.view'), 403);

        $days = in_array((int) $request->input('days'), [7, 30], true) ? (int) $request->input('days') : 7;
        $today = Carbon::today()->toDateString();
        $companyId = TenantContext::id() ?? 0;

        $stats = Cache::remember("dashboard:stats:v3:{$companyId}:{$today}", 60, function () use ($today, $ledger) {
            $todayDoCount = DeliveryOrder::query()->where('status', DoStatus::Active->value)->whereDate('do_date', $today)->count();
            $todayDoBilled = (float) DeliveryOrder::query()->where('status', DoStatus::Active->value)->whereDate('do_date', $today)->sum('amount');
            $todayDoCash = (float) DeliveryOrder::query()->where('status', DoStatus::Active->value)->whereDate('do_date', $today)->sum('received_amount');
            $todayPayments = (float) Payment::query()->whereDate('pay_date', $today)->sum('amount');
            $todayExpenses = (float) Expense::query()->whereDate('expense_date', $today)->sum('amount');
            $todayCashCollected = round($todayDoCash + $todayPayments, 2);

            $outstandings = $ledger->vehicleOutstandings(null, true);
            $ownerCreditOutstanding = (float) $ledger->ownerOutstandings(null, true)->sum('outstanding');
            $unownedVehicleOutstanding = (float) $outstandings
                ->filter(fn (array $r): bool => $r['vehicle']->owner_id === null)
                ->sum('outstanding');
            $totalCreditOutstanding = round($ownerCreditOutstanding + $unownedVehicleOutstanding, 2);

            return [
                'today_do_count' => $todayDoCount,
                'today_do_billed' => $todayDoBilled,
                'today_cash_collected' => $todayCashCollected,
                'total_credit_outstanding' => $totalCreditOutstanding,
                'registered_vehicles' => Vehicle::query()->where('status', VehicleStatus::Active->value)->count(),
                'today_expenses' => round($todayExpenses, 2),
                'today_net_cash' => round($todayCashCollected - $todayExpenses, 2),
                'top_defaulters' => $outstandings
                    ->sortByDesc('outstanding')
                    ->take(6)
                    ->map(fn (array $r) => [
                        'vehicle_id' => (int) $r['vehicle']->id,
                        'code' => (string) $r['vehicle']->code,
                        'number' => (string) $r['vehicle']->number,
                        'owner_name' => $r['vehicle']->owner_name,
                        'outstanding' => (float) $r['outstanding'],
                    ])
                    ->values()
                    ->all(),
            ];
        });

        $recentDos = DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->orderByDesc('do_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $chartStart = Carbon::today()->subDays($days - 1);
        $labels = [];
        $doSeries = [];
        $collectionSeries = [];
        $expenseSeries = [];

        $dosByDay = DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->whereDate('do_date', '>=', $chartStart->toDateString())
            ->selectRaw('do_date, SUM(amount) as billed, SUM(received_amount) as cash')
            ->groupBy('do_date')
            ->get()
            ->keyBy(fn ($r) => date('Y-m-d', strtotime((string) $r->do_date)));

        $payByDay = Payment::query()
            ->whereDate('pay_date', '>=', $chartStart->toDateString())
            ->selectRaw('pay_date, SUM(amount) as total')
            ->groupBy('pay_date')
            ->pluck('total', 'pay_date');

        $expByDay = Expense::query()
            ->whereDate('expense_date', '>=', $chartStart->toDateString())
            ->selectRaw('expense_date, SUM(amount) as total')
            ->groupBy('expense_date')
            ->pluck('total', 'expense_date');

        for ($i = 0; $i < $days; $i++) {
            $d = $chartStart->copy()->addDays($i);
            $key = $d->toDateString();
            $labels[] = $d->format('d-m');
            $doSeries[] = round((float) ($dosByDay->get($key)?->billed ?? 0), 2);
            $collectionSeries[] = round((float) ($dosByDay->get($key)?->cash ?? 0) + (float) ($payByDay[$key] ?? 0), 2);
            $expenseSeries[] = round((float) ($expByDay[$key] ?? 0), 2);
        }

        return view('dashboard', [
            'stats' => $stats,
            'recentDos' => $recentDos,
            'days' => $days,
            'chartData' => [
                'labels' => $labels,
                'do' => $doSeries,
                'collection' => $collectionSeries,
                'expense' => $expenseSeries,
            ],
        ]);
    }
}
