<?php

use App\Enums\LoadClass;
use App\Enums\PaymentMode;
use App\Models\DayLock;
use App\Models\DeliveryOrder;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\LedgerService;
use App\Services\PaymentAllocationService;
use App\Services\PrototypeImportService;
use App\Services\RateService;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function makeUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function makeVehicle(string $number = 'BR01AB1234', int $tyre = 12): Vehicle
{
    return Vehicle::create([
        'code' => 'PK'.str_pad((string) (Vehicle::count() + 1), 4, '0', STR_PAD_LEFT),
        'number' => $number,
        'tyre' => $tyre,
        'type' => '10T',
        'owner_name' => 'Ramesh Kumar',
        'status' => 'active',
        'opening_balance' => 0,
    ]);
}

test('24-hour rotation window charges less rate within 24h across midnight and full rate after 24h, excluding cancelled dos', function () {
    $operator = makeUser('Operator');
    $manager = makeUser('Manager');
    $vehicle = makeVehicle('BR01AB1001', 10); // 10 tyre: 1st = 9000, 2nd = 4000
    $doService = app(DoService::class);

    // Trip 1: 2026-12-01 09:00 => Rotation #1, First Load (9000)
    $do1 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '09:00',
        'payment_mode' => 'cash',
    ], $operator);
    expect($do1->load_class)->toBe(LoadClass::First);
    expect($do1->trip_no)->toBe(1);
    expect($do1->rotation_no)->toBe(1);
    expect((float) $do1->amount)->toBe(9000.0);

    // Trip 2: 2026-12-01 22:00 (+13h <= 24h) => Second Load (4000)
    $do2 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '22:00',
        'payment_mode' => 'credit',
    ], $operator);
    expect($do2->load_class)->toBe(LoadClass::Second);
    expect($do2->trip_no)->toBe(2);
    expect((float) $do2->hours_since_last_do)->toBe(13.0);
    expect((float) $do2->amount)->toBe(4000.0);

    // Trip 3: 2026-12-02 06:00 (next calendar date, +21h from 09:00 <= 24h) => still Second Load (4000)!
    $do3 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '06:00',
        'payment_mode' => 'credit',
    ], $operator);
    expect($do3->load_class)->toBe(LoadClass::Second);
    expect($do3->trip_no)->toBe(3);
    expect($do3->rotation_no)->toBe(1);
    expect($do3->load_sequence)->toBe(3);
    expect((float) $do3->amount)->toBe(4000.0);

    // Trip 4: 2026-12-02 10:00 (+25h from 09:00 > 24h) => New Rotation #2, Full First Load Rate (9000)!
    $do4 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
    ], $operator);
    expect($do4->load_class)->toBe(LoadClass::First);
    expect($do4->trip_no)->toBe(4);
    expect($do4->rotation_no)->toBe(2);
    expect((float) $do4->amount)->toBe(9000.0);

    // Cancel Trip 1 => Trip 2 (22:00) becomes Trip #1 (9000), and 10:00 next day (+12h <= 24h) recalculates to Second Load (4000)!
    $doService->cancel($do1, 'Driver cancelled trip', $manager);
    expect($do2->refresh()->load_class)->toBe(LoadClass::First);
    expect($do2->trip_no)->toBe(1);
    expect((float) $do2->amount)->toBe(9000.0);
    expect($do4->refresh()->load_class)->toBe(LoadClass::Second);
    expect((float) $do4->amount)->toBe(4000.0);
});

test('do numbering is sequential and idempotency key prevents duplicate submission', function () {
    $operator = makeUser('Operator');
    $vehicle = makeVehicle('BR01AB2002', 12);
    $doService = app(DoService::class);

    $key = 'dup-guard-uuid-123';
    $first = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
        'idempotency_key' => $key,
    ], $operator);

    $duplicate = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
        'idempotency_key' => $key,
    ], $operator);

    expect($duplicate->id)->toBe($first->id);
    expect($first->do_no)->toBe('DO-20261202-0001');
});

test('rate changes do not affect existing past dos', function () {
    $admin = makeUser('Admin');
    $vehicle = makeVehicle('BR01AB3003', 14); // default 14T: 10500 / 5500
    $doService = app(DoService::class);
    $rateService = app(RateService::class);

    $oldDo = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '09:00',
        'payment_mode' => 'cash',
    ], $admin);

    $rateService->storeRate(14, 12000.00, 6000.00, '2026-12-02', $admin->id);

    $newDo = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'cash',
    ], $admin);

    expect((float) $oldDo->refresh()->amount)->toBe(10500.0);
    expect((float) $newDo->amount)->toBe(12000.0);
});

test('payment fifo allocation handles partial cash dos, excess advance carryover, and delete reversal', function () {
    $accountant = makeUser('Accountant');
    $vehicle = makeVehicle('BR01AB4004', 12); // 12T: 10000 / 5200
    $doService = app(DoService::class);
    $payService = app(PaymentAllocationService::class);

    // DO1: Cash partial (10000 billed, 4000 received => 6000 due)
    $do1 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '09:00',
        'payment_mode' => 'cash',
        'received_amount' => 4000,
    ], $accountant);

    // DO2: Credit (5200 due)
    $do2 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '14:00',
        'payment_mode' => 'credit',
    ], $accountant);

    // Payment 1: 15000 => 6000 to DO1, 5200 to DO2, 3800 advance!
    $p1 = $payService->createPayment([
        'pay_date' => '2026-12-02',
        'vehicle_id' => $vehicle->id,
        'amount' => 15000,
        'mode' => 'UPI',
    ], $accountant);

    expect($do1->refresh()->outstanding())->toBe(0.0);
    expect($do2->refresh()->outstanding())->toBe(0.0);
    expect((float) $p1->unallocated_amount)->toBe(3800.0);

    // DO3 on next day (10000 credit) => 3800 advance auto-applies => 6200 due!
    $do3 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'credit',
    ], $accountant);

    expect($p1->refresh()->unallocated_amount)->toEqual(0.0);
    expect($do3->refresh()->outstanding())->toBe(6200.0);

    // Delete Payment 1 => reverses allocations cleanly!
    $payService->deletePayment($p1, $accountant);
    expect($do1->refresh()->outstanding())->toBe(6000.0);
    expect($do2->refresh()->outstanding())->toBe(5200.0);
    expect($do3->refresh()->outstanding())->toBe(10000.0);
});

test('day lock blocks new entries and ledger totals match report totals', function () {
    $admin = makeUser('Admin');
    $vehicle = makeVehicle('BR01AB5005', 10);
    $doService = app(DoService::class);
    $cat = ExpenseCategory::first();

    $do = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '10:00',
        'payment_mode' => 'credit',
    ], $admin);

    $this->actingAs($admin)->post('/expenses', [
        'expense_date' => '2026-12-01',
        'category_id' => $cat->id,
        'amount' => 1500,
        'mode' => 'cash',
    ])->assertRedirect();

    // Lock 2026-12-01
    DayLock::create(['lock_date' => '2026-12-01', 'locked_by' => $admin->id, 'locked_at' => now()]);

    $this->actingAs($admin)->post('/expenses', [
        'expense_date' => '2026-12-01',
        'category_id' => $cat->id,
        'amount' => 500,
        'mode' => 'cash',
    ])->assertSessionHasErrors('expense_date');

    $ledgerOutstanding = app(LedgerService::class)->vehicleOutstandings()->sum('outstanding');
    $reportOutstanding = app(ReportService::class)->build('vehicle_outstanding', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-01',
    ], true)['totals'][5];

    expect((float) $ledgerOutstanding)->toBe((float) $reportOutstanding);
    expect((float) $ledgerOutstanding)->toBe(9000.0);
});

test('role permissions restrict unauthorized actions across modules', function () {
    $viewer = makeUser('Viewer');
    $operator = makeUser('Operator');
    $accountant = makeUser('Accountant');

    $this->actingAs($viewer)->get('/dos')->assertOk();
    $this->actingAs($viewer)->get('/dos/create')->assertForbidden();
    $this->actingAs($operator)->post('/rates', ['tyre' => 10, 'first_load_rate' => 1, 'second_load_rate' => 1, 'effective_from' => '2026-12-02'])->assertForbidden();
    $this->actingAs($accountant)->get('/payments/create')->assertOk();
    $this->actingAs($accountant)->get('/vehicles/create')->assertForbidden();
});

test('prototype json importer imports vehicles, dos, payments, allocations, and expenses atomically', function () {
    $json = json_encode([
        'vehicles' => [
            ['code' => 'PK0099', 'number' => 'BR01ZZ9999', 'tyre' => '12', 'type' => '10T', 'owner' => 'Test Owner', 'driver' => 'Raju', 'mobile' => '9876543210', 'address' => 'Fatuha', 'note' => ''],
        ],
        'dos' => [
            ['id' => 'DO-20261130-0001', 'date' => '2026-11-30', 'time' => '10:30', 'vehicleCode' => 'PK0099', 'number' => 'BR01ZZ9999', 'tyre' => '12', 'type' => '10T', 'load' => 'first', 'amount' => 10000, 'mode' => 'credit', 'received' => 0, 'place' => 'Ghat 24F', 'party' => 'Test Owner', 'note' => ''],
        ],
        'payments' => [
            ['date' => '2026-12-01', 'vehicleCode' => 'PK0099', 'number' => 'BR01ZZ9999', 'amount' => 4000, 'mode' => 'UPI', 'ref' => 'UTR123', 'note' => '', 'alloc' => ['DO-20261130-0001' => 4000], 'unallocated' => 0],
        ],
        'rates' => ['12' => ['first' => 10000, 'second' => 5200]],
        'expenses' => [
            ['id' => 'EXP-20261130-0001', 'date' => '2026-11-30', 'category' => 'मजदूरी', 'amount' => 1500, 'mode' => 'cash', 'vendor' => 'Labour', 'by' => 'Staff', 'description' => 'Ghat work', 'ref' => '', 'bill' => '', 'note' => ''],
        ],
        'expenseCategories' => ['मजदूरी'],
        'seq' => 1,
        'vseq' => 99,
    ]);

    $result = app(PrototypeImportService::class)->import($json);
    expect($result['after']['vehicles_imported'])->toBe(1);
    expect($result['after']['dos_imported'])->toBe(1);
    expect($result['after']['payments_imported'])->toBe(1);
    expect($result['after']['expenses_imported'])->toBe(1);

    $do = DeliveryOrder::where('do_no', 'DO-20261130-0001')->firstOrFail();
    expect($do->outstanding())->toBe(6000.0);
});

test('all module pages, pdf receipts, and report exports render cleanly for admin', function () {
    $admin = makeUser('Admin');
    $vehicle = makeVehicle('BR01AB7777', 10);
    $do = app(DoService::class)->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'credit',
    ], $admin);
    $payment = app(PaymentAllocationService::class)->createPayment([
        'pay_date' => '2026-12-02',
        'vehicle_id' => $vehicle->id,
        'amount' => 3000,
        'mode' => 'Cash',
    ], $admin);

    $urls = [
        '/dashboard',
        '/vehicles',
        '/vehicles/create',
        '/rotations',
        "/vehicles/{$vehicle->id}",
        '/rates',
        '/dos',
        '/dos/create',
        "/dos/{$do->id}/receipt",
        "/dos/{$do->id}/receipt?format=thermal",
        '/payments',
        '/payments/create',
        "/payments/{$payment->id}/receipt",
        '/ledger',
        "/ledger/{$vehicle->id}",
        '/expenses',
        '/cashbook',
        '/reports',
        '/admin/settings',
        '/admin/backup-import',
        '/staff-manual',
    ];

    foreach ($urls as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }

    $this->actingAs($admin)->get("/dos/{$do->id}/pdf")->assertOk();
    $this->actingAs($admin)->get("/payments/{$payment->id}/pdf")->assertOk();
    $this->actingAs($admin)->get("/ledger/{$vehicle->id}/pdf")->assertOk();
    $this->actingAs($admin)->get('/reports/export-pdf?type=do_register')->assertOk();
    $this->actingAs($admin)->get('/reports/export-excel?type=do_register&format=xlsx')->assertOk();
    $this->actingAs($admin)
        ->getJson('/ajax/vehicles/search?active_only=1&q=7777')
        ->assertOk()
        ->assertJsonFragment(['number' => 'BR01AB7777']);

    $this->actingAs($admin)
        ->getJson("/ajax/dos/preview?vehicle_id={$vehicle->id}&date=2026-12-02&time=14:00")
        ->assertOk()
        ->assertJsonStructure(['trip_no', 'rotation_no', 'hours_since_last_do', 'rotation_expires_at', 'recent_trips']);

    // Verify dashboard works across repeated requests even with database cache store (serializable_classes = false)
    config(['cache.default' => 'database']);
    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('BR01AB7777');
});

test('prepaid trips contract bills zero on do, tracks timing and remaining count, blocks at zero, and restores on cancel or topup', function () {
    $admin = makeUser('Admin');
    $operator = makeUser('Operator');
    $doService = app(DoService::class);

    $vehicle = Vehicle::create([
        'code' => 'PK0888',
        'number' => 'BR01PP0888',
        'tyre' => 12,
        'type' => '10T',
        'owner_name' => 'Contract Party',
        'status' => 'active',
        'opening_balance' => 0,
        'billing_mode' => 'prepaid_trips',
        'prepaid_trips_total' => 2,
        'prepaid_trips_used' => 0,
        'prepaid_contract_amount' => 18000.00,
        'prepaid_contract_paid' => 18000.00,
    ]);

    // Trip 1 => ₹0 on DO, index 1, 1 remaining
    $do1 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '09:00',
        'payment_mode' => 'prepaid',
    ], $operator);

    expect($do1->payment_mode)->toBe(PaymentMode::Prepaid);
    expect($do1->is_prepaid_trip)->toBeTrue();
    expect((float) $do1->amount)->toBe(0.0);
    expect($do1->prepaid_trip_index)->toBe(1);
    expect($do1->prepaid_trips_remaining)->toBe(1);
    expect($vehicle->refresh()->prepaidTripsRemaining())->toBe(1);

    // Trip 2 => tracks hours_since_last_do (5.5h), index 2, 0 remaining
    $do2 = $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-01',
        'do_time' => '14:30',
        'payment_mode' => 'prepaid',
    ], $operator);

    expect((float) $do2->hours_since_last_do)->toBe(5.5);
    expect($do2->prepaid_trip_index)->toBe(2);
    expect($do2->prepaid_trips_remaining)->toBe(0);
    expect($vehicle->refresh()->prepaidTripsRemaining())->toBe(0);

    // Preview shows exhausted
    $this->actingAs($operator)
        ->getJson("/ajax/dos/preview?vehicle_id={$vehicle->id}&date=2026-12-02&time=10:00")
        ->assertOk()
        ->assertJson([
            'is_prepaid' => true,
            'prepaid_total' => 2,
            'prepaid_used' => 2,
            'prepaid_remaining' => 0,
            'prepaid_exhausted' => true,
        ]);

    // Trip 3 is strictly blocked at 0 remaining!
    expect(fn () => $doService->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-02',
        'do_time' => '10:00',
        'payment_mode' => 'prepaid',
    ], $operator))->toThrow(ValidationException::class);

    // Cancel Trip 2 => restores 1 remaining trip
    $doService->cancel($do2, 'Mistake entry', $admin);
    expect($vehicle->refresh()->prepaidTripsRemaining())->toBe(1);

    // Top-up +500 trips via controller => 501 remaining
    $this->actingAs($admin)
        ->post("/vehicles/{$vehicle->id}/topup-prepaid", ['add_trips' => 500])
        ->assertRedirect();
    expect($vehicle->refresh()->prepaid_trips_total)->toBe(502);
    expect($vehicle->prepaidTripsRemaining())->toBe(501);
});
