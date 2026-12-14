<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expenses\StoreExpenseRequest;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Vehicle;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenses,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Expense::class);

        $search = trim((string) $request->input('search'));
        $categoryId = $request->input('category_id');
        $mode = $request->input('mode');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $expenseList = Expense::query()
            ->with(['category', 'vehicle', 'deliveryOrder', 'creator'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('expense_no', 'like', "%{$search}%")
                        ->orWhere('vendor', 'like', "%{$search}%")
                        ->orWhere('spent_by', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when($mode, fn ($q) => $q->where('mode', $mode))
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $totalAmount = round((float) Expense::query()
            ->when($categoryId, fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when($mode, fn ($q) => $q->where('mode', $mode))
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo))
            ->sum('amount'), 2);

        $categories = ExpenseCategory::query()->orderBy('name')->get();
        $activeCategories = $categories->where('is_active', true);
        $vehicles = Vehicle::query()->orderBy('code')->get(['id', 'code', 'number']);
        $recentDos = DeliveryOrder::query()->orderByDesc('id')->limit(50)->get(['id', 'do_no', 'vehicle_number']);

        return view('expenses.index', compact(
            'expenseList',
            'totalAmount',
            'categories',
            'activeCategories',
            'vehicles',
            'recentDos',
            'search',
            'categoryId',
            'mode',
            'dateFrom',
            'dateTo'
        ));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Expense::class);

        $expense = $this->expenses->create(
            $request->validated(),
            $request->user(),
            $request->file('attachment')
        );

        return redirect()->route('expenses.index')
            ->with('success', "Expense {$expense->expense_no} saved.");
    }

    public function edit(Expense $expense): View
    {
        Gate::authorize('update', $expense);

        $categories = ExpenseCategory::query()->where('is_active', true)->orWhere('id', $expense->category_id)->orderBy('name')->get();
        $vehicles = Vehicle::query()->orderBy('code')->get(['id', 'code', 'number']);

        return view('expenses.edit', compact('expense', 'categories', 'vehicles'));
    }

    public function update(StoreExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('update', $expense);

        $updated = $this->expenses->update($expense, $request->validated(), $request->file('attachment'));

        return redirect()->route('expenses.index')
            ->with('success', "Expense {$updated->expense_no} updated.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $no = $expense->expense_no;
        $this->expenses->delete($expense);

        return back()->with('success', "Expense {$no} archived.");
    }

    public function downloadAttachment(Expense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);
        abort_unless($expense->attachment_path && Storage::disk('local')->exists($expense->attachment_path), 404);

        return Storage::disk('local')->download($expense->attachment_path);
    }
}
