<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CompanyOnboardingService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CompanyRegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $companies = Company::query()
            ->withCount(['users', 'vehicles', 'deliveryOrders'])
            ->orderBy('id')
            ->get();

        $activeCompanyId = TenantContext::id();

        return view('admin.companies.index', compact('companies', 'activeCompanyId'));
    }

    public function create(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('admin.companies.register');
    }

    public function store(Request $request, CompanyOnboardingService $onboarding): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_address' => ['required', 'string', 'max:255'],
            'company_gstin' => ['nullable', 'string', 'max:30'],
            'company_pan' => ['nullable', 'string', 'max:20'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'do_rotation_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'owner_name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'must_change_password' => ['sometimes', 'boolean'],
            'seed_rates' => ['sometimes', 'boolean'],
            'seed_categories' => ['sometimes', 'boolean'],
        ]);

        $result = $onboarding->registerCompany([
            ...$validated,
            'must_change_password' => $request->boolean('must_change_password', true),
            'seed_rates' => $request->boolean('seed_rates', true),
            'seed_categories' => $request->boolean('seed_categories', true),
        ], $request->user());

        $company = $result['company'];
        $user = $result['user'];

        return redirect()->route('companies.index')
            ->with('success', "Registered {$company->code} ({$company->name}) with Company Admin '{$user->username}'.");
    }

    public function toggleActive(Request $request, Company $company): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $company->update(['is_active' => ! $company->is_active]);

        return back()->with('success', "Company {$company->code} status updated.");
    }

    public function switchCompany(Request $request, Company $company): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $request->session()->put('active_company_id', $company->id);

        return redirect()->route('dashboard')
            ->with('success', "Switched active workspace to {$company->code} — {$company->name}.");
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
    }
}
