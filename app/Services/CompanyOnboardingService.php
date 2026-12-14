<?php

namespace App\Services;

use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Models\Rate;
use App\Models\Setting;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\ExpenseCategorySeeder;
use Database\Seeders\RateSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CompanyOnboardingService
{
    public function registerCompany(array $data, ?User $actor = null): array
    {
        $previousTenant = TenantContext::id();

        try {
            return DB::transaction(function () use ($data, $actor) {
                $nextNum = (int) Company::query()->max('id') + 1;
                $code = sprintf('CMP%03d', $nextNum);
                while (Company::query()->where('code', $code)->exists()) {
                    $nextNum++;
                    $code = sprintf('CMP%03d', $nextNum);
                }

                $company = Company::create([
                    'code' => $code,
                    'name' => trim($data['company_name']),
                    'address' => trim((string) ($data['company_address'] ?? '')),
                    'gstin' => $data['company_gstin'] ?? null,
                    'pan' => $data['company_pan'] ?? null,
                    'phone' => $data['company_phone'] ?? null,
                    'is_active' => true,
                    'do_rotation_hours' => (int) ($data['do_rotation_hours'] ?? 24),
                    'created_by' => $actor?->id,
                ]);

                TenantContext::set($company->id);

                $user = User::create([
                    'company_id' => $company->id,
                    'name' => trim($data['owner_name']),
                    'username' => strtolower(trim($data['username'])),
                    'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
                    'password' => Hash::make($data['password']),
                    'is_active' => true,
                    'must_change_password' => (bool) ($data['must_change_password'] ?? true),
                    'email_verified_at' => now(),
                ]);
                $user->assignRole('Admin');

                $this->seedCompanySettings($company, $data);

                if ($data['seed_rates'] ?? true) {
                    foreach (RateSeeder::DEFAULTS as $tyre => $prices) {
                        Rate::create([
                            'company_id' => $company->id,
                            'tyre' => $tyre,
                            'first_load_rate' => $prices['first'],
                            'second_load_rate' => $prices['second'],
                            'effective_from' => '2026-01-01',
                            'created_by' => $actor?->id ?? $user->id,
                        ]);
                    }
                }

                if ($data['seed_categories'] ?? true) {
                    foreach (ExpenseCategorySeeder::DEFAULTS as $catName) {
                        ExpenseCategory::create([
                            'company_id' => $company->id,
                            'name' => $catName,
                            'is_active' => true,
                        ]);
                    }
                }

                activity('companies')
                    ->causedBy($actor ?? $user)
                    ->performedOn($company)
                    ->withProperties([
                        'company_code' => $company->code,
                        'admin_username' => $user->username,
                    ])
                    ->event('registered')
                    ->log("Registered company {$company->code} ({$company->name}) with admin '{$user->username}'");

                return ['company' => $company, 'user' => $user];
            });
        } finally {
            TenantContext::set($previousTenant);
        }
    }

    private function seedCompanySettings(Company $company, array $data): void
    {
        $defaults = [
            'company_name' => $company->name,
            'company_address' => $company->address ?: '-',
            'company_gstin' => $company->gstin ?? '',
            'company_pan' => $company->pan ?? '',
            'company_phone' => $company->phone ?? '',
            'do_prefix' => 'DO',
            'pay_prefix' => 'PAY',
            'exp_prefix' => 'EXP',
            'vehicle_prefix' => 'PK',
            'receipt_footer' => 'Thank you for your business! / धन्यवाद!',
            'default_loading_place' => $company->address ?: '',
            'default_material' => 'Sand (बालू)',
            'currency_symbol' => '₹',
            'default_locale' => 'hi',
            'future_do_days_limit' => '1',
            'do_rotation_hours' => (string) $company->do_rotation_hours,
        ];

        foreach ($defaults as $key => $val) {
            Setting::setValue($key, $val, $company->id);
        }
    }
}
