<?php

namespace App\Http\Controllers;

use App\Http\Requests\Owners\StoreOwnerRequest;
use App\Http\Requests\Owners\UpdateOwnerRequest;
use App\Models\Owner;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledger,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Owner::class);

        $search = trim((string) $request->input('search'));
        $status = trim((string) $request->input('status'));

        $owners = Owner::query()
            ->withCount('vehicles')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('owners.index', compact('owners', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('create', Owner::class);

        return view('owners.create');
    }

    public function store(StoreOwnerRequest $request): RedirectResponse
    {
        Gate::authorize('create', Owner::class);

        $owner = Owner::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('owners.show', $owner)
            ->with('success', "Owner {$owner->name} created.");
    }

    public function quickStore(StoreOwnerRequest $request): JsonResponse
    {
        Gate::authorize('create', Owner::class);

        $validated = $request->validated();

        $existing = Owner::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])
            ->first();

        if ($existing) {
            return response()->json([
                'created' => false,
                'owner' => [
                    'id' => $existing->id,
                    'name' => $existing->name,
                    'mobile' => $existing->mobile,
                    'address' => $existing->address,
                    'credit_limit' => $existing->credit_limit,
                    'opening_balance' => $existing->opening_balance,
                ],
            ]);
        }

        $owner = Owner::create([
            ...$validated,
            'opening_balance' => (float) ($validated['opening_balance'] ?? 0),
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'created' => true,
            'owner' => [
                'id' => $owner->id,
                'name' => $owner->name,
                'mobile' => $owner->mobile,
                'address' => $owner->address,
                'credit_limit' => $owner->credit_limit,
                'opening_balance' => $owner->opening_balance,
            ],
        ], 201);
    }

    public function show(Request $request, Owner $owner): View
    {
        Gate::authorize('view', $owner);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $statement = $this->ledger->ownerStatement($owner, $dateFrom, $dateTo);
        $outstanding = $owner->currentOutstanding();

        return view('owners.show', compact('owner', 'statement', 'outstanding', 'dateFrom', 'dateTo'));
    }

    public function edit(Owner $owner): View
    {
        Gate::authorize('update', $owner);

        return view('owners.edit', compact('owner'));
    }

    public function update(UpdateOwnerRequest $request, Owner $owner): RedirectResponse
    {
        Gate::authorize('update', $owner);

        $oldName = $owner->name;
        $owner->update($request->validated());

        $owner->vehicles()
            ->where(function ($q) use ($oldName) {
                $q->whereNull('owner_name')
                    ->orWhere('owner_name', '')
                    ->orWhere('owner_name', $oldName);
            })
            ->update(['owner_name' => $owner->name]);

        return redirect()->route('owners.show', $owner)
            ->with('success', "Owner {$owner->name} updated.");
    }

    public function destroy(Owner $owner): RedirectResponse
    {
        Gate::authorize('delete', $owner);

        if ($owner->vehicles()->exists() || $owner->deliveryOrders()->exists()) {
            return back()->with('error', 'Cannot delete owner with linked vehicles or delivery orders.');
        }

        $owner->delete();

        return redirect()->route('owners.index')
            ->with('success', 'Owner deleted.');
    }
}
