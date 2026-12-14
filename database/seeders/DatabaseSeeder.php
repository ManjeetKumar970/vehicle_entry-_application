<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
        ]);

        if (TenantContext::id() === null || Company::query()->whereKey(TenantContext::id())->doesntExist()) {
            $company = Company::query()->firstOrCreate(
                ['code' => 'CMP001'],
                [
                    'name' => 'M/s P.K. CONSTRUCTION',
                    'address' => 'Mauza-Pirmohammadpur (Fatuha), Ganga Ghat, Ghaat No.-24F, Vaishali, Bihar',
                    'is_active' => true,
                    'do_rotation_hours' => 24,
                ]
            );
            TenantContext::set($company->id);
        }

        $this->call([
            SettingsSeeder::class,
            RateSeeder::class,
            ExpenseCategorySeeder::class,
        ]);
    }
}
