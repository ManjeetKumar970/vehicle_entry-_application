<?php

use App\Models\Company;
use App\Models\DeliveryOrder;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\LedgerService;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('operator can quick-add owner and vehicle and fetch vehicle with owner by number during DO creation', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Operator');

    // 1. Quick-store owner via AJAX
    $ownerResponse = $this->actingAs($operator)->postJson(route('ajax.owners.quick-store'), [
        'name' => 'Mahesh Transport',
        'mobile' => '9876543210',
        'address' => 'Fatuha Ghat',
    ])->assertCreated();

    $ownerId = $ownerResponse->json('owner.id');
    expect($ownerId)->not->toBeNull();
    expect($ownerResponse->json('owner.name'))->toBe('Mahesh Transport');

    // Quick-storing same owner name (case-insensitive) returns existing owner without duplicating
    $dupOwnerResponse = $this->actingAs($operator)->postJson(route('ajax.owners.quick-store'), [
        'name' => 'mahesh transport',
    ])->assertOk();
    expect($dupOwnerResponse->json('created'))->toBeFalse();
    expect($dupOwnerResponse->json('owner.id'))->toBe($ownerId);

    // 2. Quick-register vehicle with that owner via AJAX
    $vehicleResponse = $this->actingAs($operator)->postJson(route('ajax.vehicles.quick-store'), [
        'number' => 'br 01 ab 5555',
        'tyre' => 10,
        'type' => 'Hyva',
        'owner_id' => $ownerId,
        'driver_name' => 'Sohan Driver',
        'mobile' => '9123456789',
    ])->assertCreated();

    $vehicleId = $vehicleResponse->json('vehicle.id');
    expect($vehicleResponse->json('vehicle.number'))->toBe('BR01AB5555');
    expect($vehicleResponse->json('vehicle.owner_id'))->toBe($ownerId);
    expect($vehicleResponse->json('vehicle.owner_name'))->toBe('Mahesh Transport');

    // 3. Searching by spaced vehicle number fetches vehicle + owner details
    $searchResponse = $this->actingAs($operator)
        ->getJson(route('ajax.vehicles.search', ['active_only' => 1, 'q' => 'br 01 ab 5555']))
        ->assertOk();

    expect($searchResponse->json('0.id'))->toBe($vehicleId);
    expect($searchResponse->json('0.owner_id'))->toBe($ownerId);
    expect($searchResponse->json('0.owner_name'))->toBe('Mahesh Transport');

    // 4. Vehicle already has an owner => DO keeps vehicle's locked owner; unassigned vehicle can be assigned an owner
    $this->actingAs($operator)->post(route('dos.store'), [
        'vehicle_id' => $vehicleId,
        'do_date' => '2026-12-10',
        'do_time' => '10:30',
        'payment_mode' => 'credit',
    ])->assertRedirect();

    $do = DeliveryOrder::query()->latest('id')->firstOrFail();
    expect($do->owner_id)->toBe($ownerId);
    expect($do->owner_name)->toBe('Mahesh Transport');

    $unassignedVehicle = Vehicle::create([
        'code' => 'PK0099',
        'number' => 'BR01AB9999',
        'tyre' => 10,
        'status' => 'active',
    ]);
    $newOwner = Owner::create(['name' => 'Suresh Fleet', 'mobile' => '9988776655']);

    $this->actingAs($operator)->post(route('dos.store'), [
        'vehicle_id' => $unassignedVehicle->id,
        'owner_id' => $newOwner->id,
        'do_date' => '2026-12-10',
        'do_time' => '11:00',
        'payment_mode' => 'credit',
    ])->assertRedirect();

    $do2 = DeliveryOrder::query()->latest('id')->firstOrFail();
    expect($do2->owner_id)->toBe($newOwner->id);
    expect($unassignedVehicle->refresh()->owner_id)->toBe($newOwner->id);
});

test('owner consolidated report and owner khata aggregate multiple vehicles of the same owner', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $owner = Owner::create([
        'name' => 'Ganga Fleet Owners',
        'mobile' => '9000011111',
    ]);

    $otherOwner = Owner::create([
        'name' => 'Other Fleet',
        'mobile' => '9000022222',
    ]);

    $v1 = Vehicle::create([
        'code' => 'PK0001',
        'number' => 'BR01AA1111',
        'tyre' => 10,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
        'opening_balance' => 1000,
    ]);

    $v2 = Vehicle::create([
        'code' => 'PK0002',
        'number' => 'BR01AA2222',
        'tyre' => 12,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
        'opening_balance' => 500,
    ]);

    $vOther = Vehicle::create([
        'code' => 'PK0003',
        'number' => 'BR01BB3333',
        'tyre' => 10,
        'owner_id' => $otherOwner->id,
        'owner_name' => $otherOwner->name,
        'status' => 'active',
        'opening_balance' => 0,
    ]);

    $doService = app(DoService::class);
    $doService->create([
        'vehicle_id' => $v1->id,
        'do_date' => '2026-12-05',
        'do_time' => '09:00',
        'payment_mode' => 'credit',
    ], $admin); // 9000

    $doService->create([
        'vehicle_id' => $v2->id,
        'do_date' => '2026-12-06',
        'do_time' => '11:00',
        'payment_mode' => 'cash',
        'received_amount' => 2000,
    ], $admin); // 11000 billed, 2000 cash

    $doService->create([
        'vehicle_id' => $vOther->id,
        'do_date' => '2026-12-06',
        'do_time' => '12:00',
        'payment_mode' => 'credit',
    ], $admin); // 9000 (excluded when filtering for $owner)

    Payment::create([
        'receipt_no' => 'PAY-20261207-0001',
        'pay_date' => '2026-12-07',
        'vehicle_id' => $v1->id,
        'amount' => 3000,
        'mode' => 'Cash',
        'unallocated_amount' => 0,
    ]);

    // Total for $owner: opening (1500) + DOs (9000 + 10000 = 19000) - cash on DO (2000) - payment (3000) = 15500
    expect($owner->currentOutstanding())->toBe(15500.0);

    $statement = app(LedgerService::class)->ownerStatement($owner, '2026-12-01', '2026-12-31');
    expect($statement['summary']['vehicle_count'])->toBe(2);
    expect($statement['summary']['do_count'])->toBe(2);
    expect($statement['summary']['closing_balance'])->toBe(15500.0);

    $ownerSummary = app(ReportService::class)->build('owner_summary', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-31',
        'owner_id' => $owner->id,
    ], true);
    expect($ownerSummary['rows'])->toHaveCount(2);

    $doRegister = app(ReportService::class)->build('do_register', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-31',
        'owner_id' => $owner->id,
    ], true);
    expect($doRegister['rows'])->toHaveCount(2);

    $this->actingAs($admin)->get(route('owners.show', $owner))->assertOk()->assertSee('BR01AA1111')->assertSee('BR01AA2222');
    $this->actingAs($admin)->get(route('ledger.owner.show', $owner))->assertOk()->assertSee('Ganga Fleet Owners');
    $this->actingAs($admin)->get(route('ledger.owner.pdf', $owner))->assertOk();
    $this->actingAs($admin)->get(route('reports.index', ['type' => 'owner_summary', 'owner_id' => $owner->id]))->assertOk()->assertSee('BR01AA1111');
    $this->actingAs($admin)->get(route('reports.export-excel', ['type' => 'owner_summary', 'owner_id' => $owner->id, 'format' => 'xlsx']))->assertOk();
    $this->actingAs($admin)->get(route('reports.export-pdf', ['type' => 'owner_summary', 'owner_id' => $owner->id]))->assertOk();
});

test('owners are strictly isolated per company', function () {
    $superAdmin = User::factory()->create(['company_id' => null]);
    $superAdmin->assignRole('Admin');

    $c1 = Company::create(['code' => 'CMP101', 'name' => 'Company One', 'is_active' => true]);
    $c2 = Company::create(['code' => 'CMP102', 'name' => 'Company Two', 'is_active' => true]);

    $u1 = User::factory()->create(['company_id' => $c1->id]);
    $u1->assignRole('Admin');
    $u2 = User::factory()->create(['company_id' => $c2->id]);
    $u2->assignRole('Admin');

    $this->actingAs($u1)->post(route('owners.store'), [
        'name' => 'Company One Owner',
        'mobile' => '9111111111',
    ])->assertRedirect();

    $owner1 = Owner::withoutGlobalScope('company')->where('company_id', $c1->id)->firstOrFail();

    session()->flush();

    $this->actingAs($u2)->get(route('owners.index'))->assertOk()->assertDontSee('Company One Owner');
    $this->actingAs($u2)->get(route('owners.show', $owner1))->assertNotFound();
});
