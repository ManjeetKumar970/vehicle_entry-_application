<?php

namespace App\Services;

use App\Enums\CollectionMode;
use App\Enums\DoStatus;
use App\Enums\ExpenseMode;
use App\Models\DayLock;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function __construct(
        private readonly NumberSequenceService $sequences,
    ) {}

    public function create(array $data, User $actor, ?UploadedFile $attachment = null): Expense
    {
        if (DayLock::isDateLocked($data['expense_date'])) {
            throw ValidationException::withMessages([
                'expense_date' => 'यह तिथि लॉक है (Day Locked) — नया खर्च दर्ज नहीं किया जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($data, $actor, $attachment) {
            $path = null;
            if ($attachment) {
                $path = $attachment->store('expenses', 'local');
            }

            return Expense::create([
                'expense_no' => $data['expense_no'] ?? $this->sequences->nextExpenseNumber($data['expense_date']),
                'expense_date' => $data['expense_date'],
                'category_id' => $data['category_id'],
                'amount' => round((float) $data['amount'], 2),
                'mode' => $data['mode'],
                'vendor' => $data['vendor'] ?? null,
                'spent_by' => $data['spent_by'] ?? null,
                'description' => $data['description'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'delivery_order_id' => $data['delivery_order_id'] ?? null,
                'bill_no' => $data['bill_no'] ?? null,
                'note' => $data['note'] ?? null,
                'attachment_path' => $path,
                'created_by' => $actor->id,
            ]);
        });
    }

    public function update(Expense $expense, array $data, ?UploadedFile $attachment = null): Expense
    {
        if (DayLock::isDateLocked($expense->expense_date->toDateString()) || DayLock::isDateLocked($data['expense_date'])) {
            throw ValidationException::withMessages([
                'expense_date' => 'लॉक की गई तिथि का खर्च बदला नहीं जा सकता।',
            ]);
        }

        return DB::transaction(function () use ($expense, $data, $attachment) {
            $path = $expense->attachment_path;
            if ($attachment) {
                if ($path) {
                    Storage::disk('local')->delete($path);
                }
                $path = $attachment->store('expenses', 'local');
            }

            $expense->update([
                'expense_date' => $data['expense_date'],
                'category_id' => $data['category_id'],
                'amount' => round((float) $data['amount'], 2),
                'mode' => $data['mode'],
                'vendor' => $data['vendor'] ?? null,
                'spent_by' => $data['spent_by'] ?? null,
                'description' => $data['description'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'delivery_order_id' => $data['delivery_order_id'] ?? null,
                'bill_no' => $data['bill_no'] ?? null,
                'note' => $data['note'] ?? null,
                'attachment_path' => $path,
            ]);

            return $expense->fresh();
        });
    }

    public function delete(Expense $expense): void
    {
        if (DayLock::isDateLocked($expense->expense_date->toDateString())) {
            throw ValidationException::withMessages([
                'expense_date' => 'लॉक की गई तिथि का खर्च हटाया नहीं जा सकता।',
            ]);
        }

        $expense->delete();
    }

    /**
     * Compute Daily Cash Book: Opening Cash + Cash DO Receipts + Cash Payments - Cash Expenses = Closing Cash.
     */
    public function cashBookForDate(string $date): array
    {
        $priorDoCash = (float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->whereDate('do_date', '<', $date)
            ->sum('cash_amount');

        $priorPayCash = (float) Payment::query()
            ->where('mode', CollectionMode::Cash->value)
            ->whereDate('pay_date', '<', $date)
            ->sum('amount');

        $priorExpCash = (float) Expense::query()
            ->where('mode', ExpenseMode::Cash->value)
            ->whereDate('expense_date', '<', $date)
            ->sum('amount');

        $openingCash = round($priorDoCash + $priorPayCash - $priorExpCash, 2);

        $todayDoCash = round((float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->whereDate('do_date', $date)
            ->sum('cash_amount'), 2);

        $todayDoOnline = round((float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->whereDate('do_date', $date)
            ->sum('online_amount'), 2);

        $todayPayCash = round((float) Payment::query()
            ->where('mode', CollectionMode::Cash->value)
            ->whereDate('pay_date', $date)
            ->sum('amount'), 2);

        $todayPayOnline = round((float) Payment::query()
            ->where('mode', '!=', CollectionMode::Cash->value)
            ->whereDate('pay_date', $date)
            ->sum('amount'), 2);

        $todayExpCash = round((float) Expense::query()
            ->where('mode', ExpenseMode::Cash->value)
            ->whereDate('expense_date', $date)
            ->sum('amount'), 2);

        $closingCash = round($openingCash + $todayDoCash + $todayPayCash - $todayExpCash, 2);

        return [
            'date' => $date,
            'is_locked' => DayLock::isDateLocked($date),
            'opening_cash' => $openingCash,
            'cash_do_receipts' => $todayDoCash,
            'online_do_receipts' => $todayDoOnline,
            'cash_payments' => $todayPayCash,
            'online_payments' => $todayPayOnline,
            'cash_expenses' => $todayExpCash,
            'closing_cash' => $closingCash,
            'dos' => DeliveryOrder::query()->where('status', DoStatus::Active->value)->whereDate('do_date', $date)->where('cash_amount', '>', 0)->get(),
            'payments' => Payment::query()->with('vehicle')->where('mode', CollectionMode::Cash->value)->whereDate('pay_date', $date)->get(),
            'expenses' => Expense::query()->with('category')->where('mode', ExpenseMode::Cash->value)->whereDate('expense_date', $date)->get(),
        ];
    }
}
