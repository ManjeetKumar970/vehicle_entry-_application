<?php

namespace App\Services;

use App\Enums\CollectionMode;
use App\Enums\DoStatus;
use App\Enums\ExpenseMode;
use App\Enums\LoadClass;
use App\Enums\PaymentMode;
use App\Enums\VehicleStatus;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Rate;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Import legacy offline prototype JSON (`pkc_do_ledger_v1`) atomically with dry-run reconciliation.
 */
class PrototypeImportService
{
    public function __construct(
        private readonly NumberSequenceService $sequences,
    ) {}

    /**
     * Parse and validate JSON payload and compute reconciliation metrics.
     */
    public function inspect(string $jsonContent): array
    {
        $data = json_decode($jsonContent, true);
        if (! is_array($data)) {
            throw new InvalidArgumentException('Invalid JSON file: cannot decode prototype backup.');
        }

        $vehicles = $data['vehicles'] ?? [];
        $dos = $data['dos'] ?? [];
        $payments = $data['payments'] ?? [];
        $expenses = $data['expenses'] ?? [];
        $rates = $data['rates'] ?? [];
        $categories = $data['expenseCategories'] ?? [];

        return [
            'raw' => $data,
            'summary' => [
                'vehicles_count' => count($vehicles),
                'dos_count' => count($dos),
                'dos_total_amount' => round((float) collect($dos)->sum(fn ($d) => (float) ($d['amount'] ?? 0)), 2),
                'payments_count' => count($payments),
                'payments_total_amount' => round((float) collect($payments)->sum(fn ($p) => (float) ($p['amount'] ?? 0)), 2),
                'expenses_count' => count($expenses),
                'expenses_total_amount' => round((float) collect($expenses)->sum(fn ($e) => (float) ($e['amount'] ?? 0)), 2),
                'rates_count' => count($rates),
                'categories_count' => count($categories),
            ],
        ];
    }

    /**
     * Execute full atomic import and return reconciliation summary (before/after counts and totals).
     */
    public function import(string $jsonContent, ?User $actor = null): array
    {
        $inspected = $this->inspect($jsonContent);
        $data = $inspected['raw'];
        $sourceSummary = $inspected['summary'];
        $actorId = $actor?->id;

        return DB::transaction(function () use ($data, $sourceSummary, $actorId) {
            // 1. Rates
            foreach (($data['rates'] ?? []) as $tyre => $pair) {
                $tyreInt = (int) $tyre;
                if ($tyreInt <= 0) {
                    continue;
                }
                if (Rate::query()->where('tyre', $tyreInt)->doesntExist()) {
                    Rate::create([
                        'tyre' => $tyreInt,
                        'first_load_rate' => (float) ($pair['first'] ?? 0),
                        'second_load_rate' => (float) ($pair['second'] ?? 0),
                        'effective_from' => '2026-01-01',
                        'created_by' => $actorId,
                    ]);
                }
            }

            // 2. Expense Categories
            foreach (($data['expenseCategories'] ?? []) as $catName) {
                $name = trim((string) $catName);
                if ($name !== '') {
                    ExpenseCategory::firstOrCreate(['name' => $name], ['is_active' => true]);
                }
            }

            // 3. Vehicles (map by code and normalized number)
            $vehicleMapByCode = [];
            $vehicleMapByNumber = [];
            $importedVehicles = 0;

            foreach (($data['vehicles'] ?? []) as $row) {
                $code = strtoupper(trim((string) ($row['code'] ?? '')));
                $number = strtoupper(preg_replace('/[\s-]+/', '', (string) ($row['number'] ?? '')));
                if ($code === '' && $number === '') {
                    continue;
                }
                if ($code === '') {
                    $code = $this->sequences->nextVehicleCode();
                }

                $vehicle = Vehicle::withTrashed()->where('code', $code)
                    ->orWhere('number', $number)
                    ->first();

                if (! $vehicle) {
                    $vehicle = Vehicle::create([
                        'code' => $code,
                        'number' => $number,
                        'tyre' => (int) ($row['tyre'] ?? 10),
                        'type' => $row['type'] ?? null,
                        'owner_name' => $row['owner'] ?? null,
                        'driver_name' => $row['driver'] ?? null,
                        'mobile' => $row['mobile'] ?? null,
                        'address' => $row['address'] ?? null,
                        'note' => $row['note'] ?? null,
                        'status' => VehicleStatus::Active->value,
                        'opening_balance' => (float) ($row['openingBalance'] ?? 0),
                        'created_by' => $actorId,
                    ]);
                    $importedVehicles++;
                }

                $vehicleMapByCode[$code] = $vehicle;
                if ($number !== '') {
                    $vehicleMapByNumber[$number] = $vehicle;
                }
            }

            // 4. Delivery Orders (preserve original do_no)
            $doMapByNo = [];
            $importedDos = 0;
            $importedDoSum = 0.0;

            foreach (($data['dos'] ?? []) as $row) {
                $doNo = trim((string) ($row['id'] ?? ''));
                $date = trim((string) ($row['date'] ?? now()->toDateString()));
                $vCode = strtoupper(trim((string) ($row['vehicleCode'] ?? '')));
                $vNum = strtoupper(preg_replace('/[\s-]+/', '', (string) ($row['number'] ?? '')));

                $vehicle = $vehicleMapByCode[$vCode]
                    ?? $vehicleMapByNumber[$vNum]
                    ?? Vehicle::withTrashed()->where('code', $vCode)->orWhere('number', $vNum)->first();

                if (! $vehicle) {
                    $vehicle = Vehicle::create([
                        'code' => $vCode ?: $this->sequences->nextVehicleCode(),
                        'number' => $vNum ?: ('UNKNOWN-'.uniqid()),
                        'tyre' => (int) ($row['tyre'] ?? 10),
                        'type' => $row['type'] ?? null,
                        'status' => VehicleStatus::Active->value,
                        'created_by' => $actorId,
                    ]);
                    $vehicleMapByCode[$vehicle->code] = $vehicle;
                }

                if ($doNo === '') {
                    $doNo = $this->sequences->nextDoNumber($date);
                }

                $existing = DeliveryOrder::query()->where('do_no', $doNo)->first();
                if (! $existing) {
                    $mode = strtolower((string) ($row['mode'] ?? 'cash')) === 'credit'
                        ? PaymentMode::Credit
                        : PaymentMode::Cash;
                    $load = strtolower((string) ($row['load'] ?? 'first')) === 'second'
                        ? LoadClass::Second
                        : LoadClass::First;
                    $amt = round((float) ($row['amount'] ?? 0), 2);
                    $recv = $mode === PaymentMode::Credit ? 0.00 : round((float) ($row['received'] ?? $amt), 2);

                    $timeStr = ($row['time'] ?? '12:00').(strlen((string) ($row['time'] ?? '')) === 5 ? ':00' : '');
                    $existing = DeliveryOrder::create([
                        'do_no' => $doNo,
                        'do_date' => $date,
                        'do_time' => $timeStr,
                        'do_at' => "{$date} {$timeStr}",
                        'vehicle_id' => $vehicle->id,
                        'vehicle_code' => $vehicle->code,
                        'vehicle_number' => $vehicle->number,
                        'tyre' => (int) ($row['tyre'] ?? $vehicle->tyre),
                        'vehicle_type' => $row['type'] ?? $vehicle->type,
                        'owner_name' => $vehicle->owner_name,
                        'driver_name' => $vehicle->driver_name,
                        'mobile' => $vehicle->mobile,
                        'load_class' => $load->value,
                        'load_sequence' => $load === LoadClass::First ? 1 : 2,
                        'amount' => $amt,
                        'payment_mode' => $mode->value,
                        'cash_amount' => $recv,
                        'online_amount' => 0.00,
                        'received_amount' => $recv,
                        'loading_place' => $row['place'] ?? null,
                        'party_name' => $row['party'] ?? $vehicle->owner_name,
                        'note' => $row['note'] ?? null,
                        'status' => DoStatus::Active->value,
                        'created_by' => $actorId,
                    ]);

                    $importedDos++;
                    $importedDoSum = round($importedDoSum + $amt, 2);
                }

                $doMapByNo[$doNo] = $existing;
            }

            // 5. Payments + Explicit Allocations (`alloc` map)
            $importedPayments = 0;
            $importedPaymentSum = 0.0;

            foreach (($data['payments'] ?? []) as $row) {
                $payDate = trim((string) ($row['date'] ?? now()->toDateString()));
                $vCode = strtoupper(trim((string) ($row['vehicleCode'] ?? '')));
                $vNum = strtoupper(preg_replace('/[\s-]+/', '', (string) ($row['number'] ?? '')));
                $vehicle = $vehicleMapByCode[$vCode]
                    ?? $vehicleMapByNumber[$vNum]
                    ?? Vehicle::withTrashed()->where('code', $vCode)->orWhere('number', $vNum)->first();

                if (! $vehicle) {
                    continue;
                }

                $receiptNo = trim((string) ($row['id'] ?? '')) ?: $this->sequences->nextPaymentReceipt($payDate);
                if (Payment::withTrashed()->where('receipt_no', $receiptNo)->exists()) {
                    continue;
                }

                $modeRaw = ucfirst(strtolower(trim((string) ($row['mode'] ?? 'Cash'))));
                if ($modeRaw === 'Upi') {
                    $modeRaw = 'UPI';
                }
                $mode = CollectionMode::tryFrom($modeRaw) ?? CollectionMode::Other;

                $amt = round((float) ($row['amount'] ?? 0), 2);
                $unallocated = round((float) ($row['unallocated'] ?? 0), 2);

                $payment = Payment::create([
                    'receipt_no' => $receiptNo,
                    'pay_date' => $payDate,
                    'vehicle_id' => $vehicle->id,
                    'amount' => $amt,
                    'mode' => $mode->value,
                    'reference' => $row['ref'] ?? null,
                    'note' => $row['note'] ?? null,
                    'unallocated_amount' => $unallocated,
                    'created_by' => $actorId,
                ]);

                foreach (($row['alloc'] ?? []) as $targetDoNo => $allocAmt) {
                    $targetDo = $doMapByNo[$targetDoNo] ?? DeliveryOrder::query()->where('do_no', $targetDoNo)->first();
                    if ($targetDo && (float) $allocAmt > 0) {
                        PaymentAllocation::create([
                            'payment_id' => $payment->id,
                            'delivery_order_id' => $targetDo->id,
                            'amount' => round((float) $allocAmt, 2),
                        ]);
                    }
                }

                $importedPayments++;
                $importedPaymentSum = round($importedPaymentSum + $amt, 2);
            }

            // 6. Expenses
            $importedExpenses = 0;
            $importedExpenseSum = 0.0;

            foreach (($data['expenses'] ?? []) as $row) {
                $expNo = trim((string) ($row['id'] ?? '')) ?: $this->sequences->nextExpenseNumber($row['date'] ?? now()->toDateString());
                if (Expense::withTrashed()->where('expense_no', $expNo)->exists()) {
                    continue;
                }

                $catName = trim((string) ($row['category'] ?? 'अन्य')) ?: 'अन्य';
                $category = ExpenseCategory::firstOrCreate(['name' => $catName], ['is_active' => true]);
                $modeVal = strtolower(trim((string) ($row['mode'] ?? 'cash')));
                $mode = ExpenseMode::tryFrom($modeVal) ?? ExpenseMode::Cash;
                $amt = round((float) ($row['amount'] ?? 0), 2);

                Expense::create([
                    'expense_no' => $expNo,
                    'expense_date' => $row['date'] ?? now()->toDateString(),
                    'category_id' => $category->id,
                    'amount' => $amt,
                    'mode' => $mode->value,
                    'vendor' => $row['vendor'] ?? null,
                    'spent_by' => $row['by'] ?? null,
                    'description' => $row['description'] ?? null,
                    'bill_no' => $row['bill'] ?? ($row['ref'] ?? null),
                    'note' => $row['note'] ?? null,
                    'created_by' => $actorId,
                ]);

                $importedExpenses++;
                $importedExpenseSum = round($importedExpenseSum + $amt, 2);
            }

            // 7. Advance number sequences safely past legacy counters
            if (! empty($data['vseq'])) {
                $this->sequences->ensureMinimum('vehicle', '', (int) $data['vseq']);
            }
            $this->sequences->ensureMinimum('vehicle', '', Vehicle::withTrashed()->count());

            if (! empty($data['seq'])) {
                $this->sequences->ensureMinimum('do', now()->format('Ymd'), (int) $data['seq']);
            }

            return [
                'before' => $sourceSummary,
                'after' => [
                    'vehicles_imported' => $importedVehicles,
                    'dos_imported' => $importedDos,
                    'dos_total_amount' => $importedDoSum,
                    'payments_imported' => $importedPayments,
                    'payments_total_amount' => $importedPaymentSum,
                    'expenses_imported' => $importedExpenses,
                    'expenses_total_amount' => $importedExpenseSum,
                ],
            ];
        });
    }
}
