<?php

use App\Enums\PaymentMode;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\ExpenseService;
use App\Services\LedgerService;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('owner-wise credit payment distributes FIFO across vehicles and full payment with discount settles account accurately', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $owner = Owner::create([
        'name' => 'Raja Fleet Transport',
        'mobile' => '9876501234',
        'opening_balance' => 5000.00,
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $v1 = Vehicle::create([
        'code' => 'PK0201',
        'number' => 'BR01RF1001',
        'tyre' => 10,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
        'created_by' => $admin->id,
    ]);

    $v2 = Vehicle::create([
        'code' => 'PK0202',
        'number' => 'BR01RF1002',
        'tyre' => 10,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
        'created_by' => $admin->id,
    ]);

    $doService = app(DoService::class);
    $do1 = $doService->create([
        'vehicle_id' => $v1->id,
        'owner_id' => $owner->id,
        'do_date' => '2026-12-10',
        'do_time' => '09:00',
        'amount' => 10000.00,
        'payment_mode' => PaymentMode::Credit->value,
        'cash_amount' => 0,
        'online_amount' => 0,
    ], $admin);

    $do2 = $doService->create([
        'vehicle_id' => $v2->id,
        'owner_id' => $owner->id,
        'do_date' => '2026-12-11',
        'do_time' => '10:00',
        'amount' => 15000.00,
        'payment_mode' => PaymentMode::Credit->value,
        'cash_amount' => 0,
        'online_amount' => 0,
    ], $admin);

    expect($v1->fresh()->currentOutstanding())->toBe(10000.0);
    expect($v2->fresh()->currentOutstanding())->toBe(15000.0);
    expect($owner->fresh()->currentOutstanding())->toBe(30000.0);

    // 1. Live preview returns remaining balances and per-vehicle breakdown
    $preview = $this->actingAs($admin)
        ->getJson(route('ajax.payments.preview', [
            'owner_id' => $owner->id,
            'amount' => 0,
            'discount_amount' => 0,
        ]))
        ->assertOk()
        ->json();

    expect((float) $preview['total_billed'])->toBe(30000.0);
    expect((float) $preview['total_paid_so_far'])->toBe(0.0);
    expect((float) $preview['total_remaining'])->toBe(30000.0);
    expect($preview['vehicle_breakdown'])->toHaveCount(2);

    // 2. Owner-level partial payment (15,000) settles DO1 (10,000) and partially settles DO2 (5,000)
    $this->actingAs($admin)->post(route('payments.store'), [
        'pay_date' => '2026-12-12',
        'owner_id' => $owner->id,
        'vehicle_id' => '',
        'amount' => 15000.00,
        'discount_amount' => 0,
        'mode' => 'Cash',
        'reference' => 'CASH-OWN-1',
    ])->assertRedirect();

    $p1 = Payment::query()->latest('id')->firstOrFail();
    expect($p1->vehicle_id)->toBeNull();
    expect($p1->owner_id)->toBe($owner->id);
    expect($do1->fresh()->outstanding())->toBe(0.0);
    expect($do2->fresh()->outstanding())->toBe(10000.0);
    expect($v1->fresh()->currentOutstanding())->toBe(0.0);
    expect($v2->fresh()->currentOutstanding())->toBe(10000.0);
    expect($owner->fresh()->currentOutstanding())->toBe(15000.0);

    // 3. Full payment settlement on remaining 15,000 with 1,500 discount -> Paid 13,500 + Discount 1,500
    $this->actingAs($admin)->post(route('payments.store'), [
        'pay_date' => '2026-12-12',
        'owner_id' => $owner->id,
        'vehicle_id' => '',
        'amount' => 13500.00,
        'discount_amount' => 1500.00,
        'mode' => 'Cash',
        'note' => 'Full settlement with rebate',
    ])->assertRedirect();

    $p2 = Payment::query()->latest('id')->firstOrFail();
    expect((float) $p2->amount)->toBe(13500.0);
    expect((float) $p2->discount_amount)->toBe(1500.0);
    expect($p2->settledAmount())->toBe(15000.0);
    expect((float) $p2->unallocated_amount)->toBe(5000.0);
    expect($do2->fresh()->outstanding())->toBe(0.0);
    expect($v1->fresh()->currentOutstanding())->toBe(0.0);
    expect($v2->fresh()->currentOutstanding())->toBe(0.0);
    expect($owner->fresh()->currentOutstanding())->toBe(0.0);

    // 4. Cash Book counts actual money received (15,000 + 13,500 = 28,500), excluding 1,500 discount
    $cashBook = app(ExpenseService::class)->cashBookForDate('2026-12-12');
    expect((float) $cashBook['cash_payments'])->toBe(28500.0);

    // 5. Ledger & Reports reflect owner-level payments and discounts accurately
    $ownerStatement = app(LedgerService::class)->ownerStatement($owner, '2026-12-01', '2026-12-31');
    expect((float) $ownerStatement['summary']['closing_balance'])->toBe(0.0);
    expect((float) $ownerStatement['summary']['credit_payments_received'])->toBe(28500.0);
    expect((float) $ownerStatement['summary']['discounts_allowed'])->toBe(1500.0);

    $v2Statement = app(LedgerService::class)->vehicleStatement($v2, '2026-12-01', '2026-12-31');
    expect((float) $v2Statement['summary']['closing_balance'])->toBe(0.0);

    $paymentReport = app(ReportService::class)->build('payment_entries', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-31',
        'owner_id' => $owner->id,
    ], true);
    expect($paymentReport['rows'])->toHaveCount(2);

    // 5b. Creating a new DO after settling opening_balance + earlier DOs must NOT falsely consume unallocated_amount that cleared opening_balance
    $do3 = $doService->create([
        'vehicle_id' => $v1->id,
        'owner_id' => $owner->id,
        'do_date' => '2026-12-13',
        'do_time' => '09:00',
        'amount' => 9000.00,
        'payment_mode' => PaymentMode::Credit->value,
        'cash_amount' => 0,
        'online_amount' => 0,
    ], $admin);

    expect($do3->fresh()->outstanding())->toBe(9000.0);
    expect($owner->fresh()->currentOutstanding())->toBe(9000.0);
    $doService->cancel($do3, 'Cleanup test DO3', $admin);

    // 6. Receipt, PDF, index, and edit pages render cleanly
    $this->actingAs($admin)->get(route('payments.index', ['owner_id' => $owner->id]))->assertOk()->assertSee('Raja Fleet Transport');
    $this->actingAs($admin)->get(route('payments.create', ['owner_id' => $owner->id]))->assertOk()->assertSee('Raja Fleet Transport');
    $this->actingAs($admin)->get(route('payments.edit', $p2))->assertOk()->assertSee('Update');
    $this->actingAs($admin)->get(route('payments.receipt', $p2))->assertOk()->assertSee('Settlement Discount Allowed');
    $this->actingAs($admin)->get(route('payments.pdf', $p2))->assertOk();

    // 7. Deleting payment reverses FIFO allocations & restores remaining dues
    $this->actingAs($admin)->delete(route('payments.destroy', $p2))->assertRedirect(route('payments.index'));
    expect($do2->fresh()->outstanding())->toBe(10000.0);
    expect($owner->fresh()->currentOutstanding())->toBe(15000.0);
});

test('single vehicle payment with discount settles DO and rejects zero amount plus zero discount', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $owner = Owner::create([
        'name' => 'Single Truck Owner',
        'mobile' => '9876540001',
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $vehicle = Vehicle::create([
        'code' => 'PK0209',
        'number' => 'BR01ST9009',
        'tyre' => 10,
        'owner_id' => $owner->id,
        'owner_name' => $owner->name,
        'status' => 'active',
        'created_by' => $admin->id,
    ]);

    $do = app(DoService::class)->create([
        'vehicle_id' => $vehicle->id,
        'owner_id' => $owner->id,
        'do_date' => '2026-12-10',
        'do_time' => '11:00',
        'amount' => 10000.00,
        'payment_mode' => PaymentMode::Credit->value,
        'cash_amount' => 0,
        'online_amount' => 0,
    ], $admin);

    $this->actingAs($admin)->post(route('payments.store'), [
        'pay_date' => '2026-12-12',
        'vehicle_id' => $vehicle->id,
        'amount' => 0,
        'discount_amount' => 0,
        'mode' => 'UPI',
    ])->assertSessionHasErrors('amount');

    $this->actingAs($admin)->post(route('payments.store'), [
        'pay_date' => '2026-12-12',
        'vehicle_id' => $vehicle->id,
        'amount' => 8800.00,
        'discount_amount' => 1200.00,
        'mode' => 'UPI',
        'reference' => 'UTR-123',
    ])->assertRedirect();

    expect($do->fresh()->outstanding())->toBe(0.0);
    expect($vehicle->fresh()->currentOutstanding())->toBe(0.0);
    expect($owner->fresh()->currentOutstanding())->toBe(0.0);
});
