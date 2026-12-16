<?php

use App\Enums\PaymentMode;
use App\Models\DeliveryOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DoService;
use App\Services\ExpenseService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('do supports full online, split cash+online, and partial cash/online+credit with accurate cashbook separation', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Operator');
    $doService = app(DoService::class);
    $expenses = app(ExpenseService::class);

    $v1 = Vehicle::create(['code' => 'PK0101', 'number' => 'BR01CC1111', 'tyre' => 10, 'status' => 'active']); // 9000 / 4000
    $v2 = Vehicle::create(['code' => 'PK0102', 'number' => 'BR01CC2222', 'tyre' => 10, 'status' => 'active']);
    $v3 = Vehicle::create(['code' => 'PK0103', 'number' => 'BR01CC3333', 'tyre' => 10, 'status' => 'active']);
    $v4 = Vehicle::create(['code' => 'PK0104', 'number' => 'BR01CC4444', 'tyre' => 10, 'status' => 'active']);

    // 1. Full Online
    $doOnline = $doService->create([
        'vehicle_id' => $v1->id,
        'do_date' => '2026-12-12',
        'do_time' => '09:00',
        'payment_mode' => 'online',
        'cash_amount' => 0,
        'online_amount' => 9000,
        'online_reference' => 'UPI-9991',
    ], $operator);

    expect($doOnline->payment_mode)->toBe(PaymentMode::Online);
    expect((float) $doOnline->cash_amount)->toBe(0.0);
    expect((float) $doOnline->online_amount)->toBe(9000.0);
    expect((float) $doOnline->received_amount)->toBe(9000.0);
    expect($doOnline->outstanding())->toBe(0.0);

    // 2. Split Cash (4000) + Online (5000) = 9000 full paid
    $doSplitFull = $doService->create([
        'vehicle_id' => $v2->id,
        'do_date' => '2026-12-12',
        'do_time' => '10:00',
        'payment_mode' => 'split',
        'cash_amount' => 4000,
        'online_amount' => 5000,
        'online_reference' => 'UTR-8882',
    ], $operator);

    expect($doSplitFull->payment_mode)->toBe(PaymentMode::Split);
    expect((float) $doSplitFull->cash_amount)->toBe(4000.0);
    expect((float) $doSplitFull->online_amount)->toBe(5000.0);
    expect((float) $doSplitFull->received_amount)->toBe(9000.0);
    expect($doSplitFull->outstanding())->toBe(0.0);

    // 3. 3-way Split: Cash (3000) + Online (2000) + Credit (4000)
    $doThreeWay = $doService->create([
        'vehicle_id' => $v3->id,
        'do_date' => '2026-12-12',
        'do_time' => '11:00',
        'payment_mode' => 'split',
        'cash_amount' => 3000,
        'online_amount' => 2000,
    ], $operator);

    expect($doThreeWay->payment_mode)->toBe(PaymentMode::Split);
    expect((float) $doThreeWay->received_amount)->toBe(5000.0);
    expect($doThreeWay->outstanding())->toBe(4000.0);

    // 4. Partial Online (4000) + Credit (5000)
    $doPartialOnline = $doService->create([
        'vehicle_id' => $v4->id,
        'do_date' => '2026-12-12',
        'do_time' => '12:00',
        'payment_mode' => 'online',
        'cash_amount' => 0,
        'online_amount' => 4000,
    ], $operator);

    expect($doPartialOnline->payment_mode)->toBe(PaymentMode::Split);
    expect($doPartialOnline->outstanding())->toBe(5000.0);

    // Physical Cash Book ONLY includes cash_amount (4000 + 3000 = 7000), while online is tracked separately (9000+5000+2000+4000 = 20000)
    $cashBook = $expenses->cashBookForDate('2026-12-12');
    expect($cashBook['cash_do_receipts'])->toBe(7000.0);
    expect($cashBook['online_do_receipts'])->toBe(20000.0);
    expect($cashBook['closing_cash'])->toBe(7000.0);

    // Half-page receipt & full A4 PDF render split breakdown cleanly
    $this->actingAs($operator)->get(route('dos.receipt', $doSplitFull))
        ->assertOk()
        ->assertSee('Half Page (A4 Half / A5)')
        ->assertSee('HALF PAGE CUT LINE')
        ->assertSee('UTR-8882');

    $this->actingAs($operator)->get(route('dos.pdf', $doSplitFull))->assertOk();
});

test('split payment rejects cash plus online exceeding total do amount', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Operator');
    $vehicle = Vehicle::create(['code' => 'PK0105', 'number' => 'BR01CC5555', 'tyre' => 10, 'status' => 'active']);

    expect(fn (): DeliveryOrder => app(DoService::class)->create([
        'vehicle_id' => $vehicle->id,
        'do_date' => '2026-12-12',
        'do_time' => '13:00',
        'payment_mode' => 'split',
        'cash_amount' => 6000,
        'online_amount' => 5000, // 11000 > 9000
    ], $operator))->toThrow(ValidationException::class);
});
