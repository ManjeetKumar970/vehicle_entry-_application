<?php

use App\Models\Company;
use App\Models\DeliveryOrder;
use App\Models\Rate;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('only super admin can access company registration page and register a new isolated company', function () {
    $superAdmin = User::factory()->create(['company_id' => null, 'username' => 'superadmin']);
    $superAdmin->assignRole('Admin');

    $this->actingAs($superAdmin)->get('/admin/companies')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/companies/register')->assertOk();

    $this->actingAs($superAdmin)->post('/admin/companies/register', [
        'company_name' => 'Ganga Sand Suppliers',
        'company_address' => 'Fatuha Ghat 12',
        'company_phone' => '9876543210',
        'do_rotation_hours' => 24,
        'owner_name' => 'Suresh Yadav',
        'username' => 'gangasand',
        'email' => 'ganga@example.com',
        'password' => 'Ganga1234',
        'password_confirmation' => 'Ganga1234',
        'must_change_password' => 0,
        'seed_rates' => 1,
        'seed_categories' => 1,
    ])->assertRedirect(route('companies.index'));

    $company2 = Company::where('name', 'Ganga Sand Suppliers')->firstOrFail();
    $company2Admin = User::where('username', 'gangasand')->firstOrFail();

    expect($company2Admin->company_id)->toBe($company2->id);
    expect($company2Admin->hasRole('Admin'))->toBeTrue();
    expect($company2Admin->isSuperAdmin())->toBeFalse();

    // Default rates seeded for Company 2
    TenantContext::set($company2->id);
    expect(Rate::count())->toBe(5);
    TenantContext::clear();

    // Company 2 Admin CANNOT access Super Admin company registration or directory
    $this->actingAs($company2Admin)->get('/admin/companies')->assertForbidden();
    $this->actingAs($company2Admin)->get('/admin/companies/register')->assertForbidden();
    $this->actingAs($company2Admin)->post('/admin/companies/register', [])->assertForbidden();
});

test('companies have complete data isolation for vehicles, dos, and staff users', function () {
    $superAdmin = User::factory()->create(['company_id' => null]);
    $superAdmin->assignRole('Admin');

    $this->actingAs($superAdmin)->post('/admin/companies/register', [
        'company_name' => 'Company Two Transport',
        'company_address' => 'Patna',
        'do_rotation_hours' => 24,
        'owner_name' => 'Owner Two',
        'username' => 'owner2',
        'password' => 'OwnerTwo123',
        'password_confirmation' => 'OwnerTwo123',
        'must_change_password' => 0,
        'seed_rates' => 1,
        'seed_categories' => 1,
    ])->assertRedirect();

    $company1 = Company::where('code', 'CMP001')->firstOrFail();
    $company1User = User::factory()->create(['company_id' => $company1->id, 'username' => 'owner1']);
    $company1User->assignRole('Admin');

    $company2User = User::where('username', 'owner2')->firstOrFail();

    // Company 1 creates vehicle BR01AB1234 + DO
    $this->actingAs($company1User)->post('/vehicles', [
        'number' => 'BR01AB1234',
        'tyre' => 10,
        'status' => 'active',
        'billing_mode' => 'standard',
    ])->assertRedirect();

    $v1 = Vehicle::withoutGlobalScope('company')->where('company_id', $company1->id)->firstOrFail();
    $this->actingAs($company1User)->post('/dos', [
        'vehicle_id' => $v1->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
    ])->assertRedirect();

    // Company 2 creates its OWN vehicle with the SAME number BR01AB1234 cleanly!
    $this->actingAs($company2User)->post('/vehicles', [
        'number' => 'BR01AB1234',
        'tyre' => 12,
        'status' => 'active',
        'billing_mode' => 'standard',
    ])->assertRedirect();

    // Company 2 sees ONLY its own vehicle and 0 DOs
    $this->actingAs($company2User)->get('/vehicles')->assertOk()->assertSee('12 Tyre');
    $this->actingAs($company2User)->get('/dos')->assertOk()->assertDontSee($v1->owner_name ?: 'DO-20261202-0001');

    expect(DeliveryOrder::withoutGlobalScope('company')->where('company_id', $company1->id)->count())->toBe(1);
    expect(DeliveryOrder::withoutGlobalScope('company')->where('company_id', $company2User->company_id)->count())->toBe(0);

    // Company 2 Admin CANNOT edit Company 1 user
    $this->actingAs($company2User)->get("/admin/users/{$company1User->id}/edit")->assertForbidden();

    // Deactivating Company 2 blocks Company 2 Admin from continuing session
    $this->actingAs($superAdmin)->patch("/admin/companies/{$company2User->company_id}/toggle-active")->assertRedirect();
    $this->actingAs($company2User)->get('/dashboard')->assertRedirect(route('login'));
});
