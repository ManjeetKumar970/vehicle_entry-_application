<?php

use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Owner;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\LedgerService;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('owner opening balance is included in owner outstanding and consolidated khata statement', function () {
    $owner = Owner::create([
        'name' => 'Opening Balance Fleet',
        'mobile' => '9876500001',
        'opening_balance' => 12500,
    ]);

    $vehicle = Vehicle::create([
        'code' => 'PK0201',
        'number' => 'BR01DD1111',
        'tyre' => 10,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
        'opening_balance' => 2500,
    ]);

    expect($owner->currentOutstanding())->toBe(15000.0);

    $statement = app(LedgerService::class)->ownerStatement($owner, '2026-12-01', '2026-12-31');
    expect($statement['opening_balance'])->toBe(15000.0);
    expect($statement['summary']['closing_balance'])->toBe(15000.0);
});

test('owner credit limit blocks credit or partial do creation while allowing full cash or online do', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Operator');
    $doService = app(DoService::class);

    $owner = Owner::create([
        'name' => 'Capped Owner',
        'credit_limit' => 10000,
        'opening_balance' => 5000,
    ]);

    $vehicle = Vehicle::create([
        'code' => 'PK0202',
        'number' => 'BR01DD2222',
        'tyre' => 10, // 1st load = 9000
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
    ]);

    // 5000 opening + 9000 credit = 14000 > 10000 limit => STOPPED!
    expect(fn (): DeliveryOrder => $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-12',
        'do_time' => '09:00',
        'payment_mode' => 'credit',
    ], $operator))->toThrow(ValidationException::class);

    // Partial: 5000 opening + 6000 unpaid (3000 cash) = 11000 > 10000 => STOPPED!
    expect(fn (): DeliveryOrder => $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-12',
        'do_time' => '09:15',
        'payment_mode' => 'cash',
        'cash_amount' => 3000,
        'online_amount' => 0,
    ], $operator))->toThrow(ValidationException::class);

    // Partial within limit: 5000 opening + 4000 unpaid (5000 cash) = 9000 <= 10000 => ALLOWED!
    $allowedPartial = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-12',
        'do_time' => '09:30',
        'payment_mode' => 'cash',
        'cash_amount' => 5000,
        'online_amount' => 0,
    ], $operator);
    expect($allowedPartial->outstanding())->toBe(4000.0);

    // Full Online DO (0 new credit) even near/at limit => ALLOWED!
    $allowedOnline = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-12',
        'do_time' => '10:00',
        'payment_mode' => 'online',
        'cash_amount' => 0,
        'online_amount' => 4000,
    ], $operator);
    expect($allowedOnline->outstanding())->toBe(0.0);
});

test('date and time search filter and report opening cash summary work accurately', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $doService = app(DoService::class);
    $cat = ExpenseCategory::query()->firstOrFail();

    $vehicle = Vehicle::create([
        'code' => 'PK0203',
        'number' => 'BR01DD3333',
        'tyre' => 10,
        'status' => 'active',
    ]);

    // Prior day cash DO (9000) and cash expense (2000) => Opening cash on 2026-12-15 = 7000
    $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-14',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
        'cash_amount' => 9000,
        'online_amount' => 0,
    ], $admin);

    Expense::create([
        'expense_no' => 'EXP-20261214-0001',
        'expense_date' => '2026-12-14',
        'category_id' => $cat->id,
        'amount' => 2000,
        'mode' => 'cash',
    ]);

    // Target day: morning 08:30 (4000 cash) & evening 19:30 (9000 cash)
    $morning = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-15',
        'do_time' => '08:30',
        'payment_mode' => 'cash',
        'cash_amount' => 4000,
        'online_amount' => 0,
    ], $admin);

    $evening = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-15',
        'do_time' => '19:30',
        'payment_mode' => 'cash',
        'cash_amount' => 9000,
        'online_amount' => 0,
    ], $admin);

    Expense::create([
        'expense_no' => 'EXP-20261215-0001',
        'expense_date' => '2026-12-15',
        'category_id' => $cat->id,
        'amount' => 1500,
        'mode' => 'cash',
    ]);

    // DO index date+time filter excludes evening DO
    $this->actingAs($admin)
        ->get(route('dos.index', [
            'date_from' => '2026-12-15',
            'time_from' => '08:00',
            'date_to' => '2026-12-15',
            'time_to' => '12:00',
        ]))
        ->assertOk()
        ->assertSee($morning->do_no)
        ->assertDontSee($evening->do_no);

    // ReportService date+time filter & opening cash summary
    $report = app(ReportService::class)->build('do_register', [
        'date_from' => '2026-12-15',
        'time_from' => '00:00',
        'date_to' => '2026-12-15',
        'time_to' => '12:00',
    ], true);

    expect($report['rows'])->toHaveCount(1);
    expect($report['opening_summary']['opening_cash'])->toBe(7000.0);
    expect($report['opening_summary']['period_cash_in'])->toBe(4000.0);
    expect($report['opening_summary']['period_cash_expenses'])->toBe(1500.0);
    expect($report['opening_summary']['closing_cash'])->toBe(9500.0);
});

test('mobile number must be exactly 10 digits and vehicle create page renders clean alpine script', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)->post(route('owners.store'), [
        'name' => 'Bad Mobile Owner',
        'mobile' => '12345',
    ])->assertSessionHasErrors('mobile');

    $this->actingAs($admin)->post(route('vehicles.store'), [
        'number' => 'BR01DD4444',
        'tyre' => 10,
        'status' => 'active',
        'billing_mode' => 'standard',
        'mobile' => '987654',
    ])->assertSessionHasErrors('mobile');

    Owner::create(['name' => 'Searchable Owner', 'mobile' => '9876543210']);

    $this->actingAs($admin)->get(route('vehicles.create'))
        ->assertOk()
        ->assertSee('x-data="vehicleOwnerForm()"', false)
        ->assertSee('Searchable Owner');

    $v = Vehicle::create(['code' => 'PK0299', 'number' => 'BR01DD9999', 'tyre' => 10, 'status' => 'active']);
    $do = app(DoService::class)->create([
        'vehicle_id' => $v->id,
        'do_date' => '2026-12-15',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
    ], $admin);

    $this->actingAs($admin)->get(route('dos.edit', $do))
        ->assertOk()
        ->assertSee('x-data="doEditForm()"', false)
        ->assertDontSee('} } }">', false);
});

test('trips display ordinal trip numbers such as 1st Trip through 5th Trip instead of repeating second load', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $owner = Owner::create(['name' => 'Multi Trip Owner', 'mobile' => '9876512345']);
    $vehicle = Vehicle::create([
        'code' => 'PK0301',
        'number' => 'BR01EE1111',
        'tyre' => 10,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
    ]);

    $doService = app(DoService::class);
    $created = [];
    for ($i = 1; $i <= 5; $i++) {
        $created[] = $doService->create([
            'vehicle_id' => $vehicle->id,
            'do_date' => '2026-12-15',
            'do_time' => sprintf('%02d:00', 8 + $i),
            'payment_mode' => 'credit',
        ], $admin);
    }

    expect($created[0]->tripLabel())->toBe('1st Trip');
    expect($created[1]->tripLabel())->toBe('2nd Trip');
    expect($created[2]->tripLabel())->toBe('3rd Trip');
    expect($created[3]->tripLabel())->toBe('4th Trip');
    expect($created[4]->tripLabel())->toBe('5th Trip');

    $statement = app(LedgerService::class)->ownerStatement($owner, '2026-12-15', '2026-12-15');
    expect($statement['rows'][0]['particulars'])->toContain('1st Trip');
    expect($statement['rows'][4]['particulars'])->toContain('5th Trip');
    expect($statement['rows'][4]['particulars'])->not->toContain('second load');
});
