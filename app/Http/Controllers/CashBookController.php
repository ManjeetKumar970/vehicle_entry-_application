<?php

namespace App\Http\Controllers;

use App\Models\DayLock;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashBookController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenses,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('expenses.view') || $request->user()->can('reports.view'), 403);

        $date = $request->input('date', now()->toDateString());
        $cashBook = $this->expenses->cashBookForDate($date);
        $recentLocks = DayLock::query()->with('locker')->orderByDesc('lock_date')->limit(15)->get();

        return view('cashbook.index', compact('cashBook', 'date', 'recentLocks'));
    }

    public function lock(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('day.lock'), 403);

        $validated = $request->validate([
            'lock_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DayLock::firstOrCreate(
            ['lock_date' => $validated['lock_date']],
            [
                'locked_by' => $request->user()->id,
                'locked_at' => now(),
                'note' => $validated['note'] ?? 'Day closed',
            ]
        );

        return back()->with('success', "Date {$validated['lock_date']} locked.");
    }

    public function unlock(Request $request, DayLock $dayLock): RedirectResponse
    {
        abort_unless($request->user()->can('day.lock'), 403);

        $dateStr = $dayLock->lock_date->toDateString();
        $dayLock->delete();

        return back()->with('success', "Date {$dateStr} unlocked.");
    }
}
