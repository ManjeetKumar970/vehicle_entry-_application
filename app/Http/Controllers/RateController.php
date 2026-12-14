<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rates\StoreRateRequest;
use App\Models\Rate;
use App\Services\RateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RateController extends Controller
{
    public function __construct(
        private readonly RateService $rates,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Rate::class);

        $currentRates = $this->rates->currentRates();
        $history = Rate::query()
            ->with('creator')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->paginate(25);

        return view('rates.index', compact('currentRates', 'history'));
    }

    public function store(StoreRateRequest $request): RedirectResponse
    {
        Gate::authorize('update', Rate::class);

        $validated = $request->validated();
        $this->rates->storeRate(
            (int) $validated['tyre'],
            (float) $validated['first_load_rate'],
            (float) $validated['second_load_rate'],
            $validated['effective_from'],
            $request->user()->id
        );

        return redirect()->route('rates.index')
            ->with('success', "{$validated['tyre']} Tyre rate updated effective from {$validated['effective_from']}.");
    }

    public function resetDefaults(Request $request): RedirectResponse
    {
        Gate::authorize('update', Rate::class);

        $this->rates->resetToDefaults($request->user()->id);

        return redirect()->route('rates.index')
            ->with('success', 'All default rates restored effective today.');
    }
}
