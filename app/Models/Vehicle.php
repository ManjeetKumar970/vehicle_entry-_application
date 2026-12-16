<?php

namespace App\Models;

use App\Enums\DoStatus;
use App\Enums\VehicleStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Vehicle extends Model
{
    use BelongsToCompany, LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'number',
        'tyre',
        'type',
        'owner_id',
        'owner_name',
        'driver_name',
        'mobile',
        'address',
        'note',
        'status',
        'credit_limit',
        'opening_balance',
        'billing_mode',
        'prepaid_trips_total',
        'prepaid_trips_used',
        'prepaid_contract_amount',
        'prepaid_contract_paid',
        'prepaid_valid_until',
        'prepaid_notes',
        'site_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tyre' => 'integer',
            'status' => VehicleStatus::class,
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'prepaid_trips_total' => 'integer',
            'prepaid_trips_used' => 'integer',
            'prepaid_contract_amount' => 'decimal:2',
            'prepaid_contract_paid' => 'decimal:2',
            'prepaid_valid_until' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('vehicles')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $e) => "Vehicle {$this->code} ({$this->number}) {$e}");
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', VehicleStatus::Active->value);
    }

    /**
     * Compute current net outstanding balance:
     * opening_balance + sum(active DO amount - received_amount) - sum(direct payments + discounts) - sum(owner-level allocations).
     */
    public function currentOutstanding(): float
    {
        $doNetCredit = (float) $this->deliveryOrders()
            ->where('status', DoStatus::Active->value)
            ->selectRaw('COALESCE(SUM(amount - received_amount), 0) as net')
            ->value('net');

        $directPaymentsTotal = (float) $this->payments()
            ->selectRaw('COALESCE(SUM(amount + discount_amount), 0) as settled')
            ->value('settled');

        $ownerAllocatedTotal = (float) PaymentAllocation::query()
            ->whereHas('deliveryOrder', fn ($q) => $q->where('vehicle_id', $this->id)->where('status', DoStatus::Active->value))
            ->whereHas('payment', fn ($q) => $q->whereNull('vehicle_id')->whereNull('deleted_at'))
            ->sum('amount');

        return round((float) $this->opening_balance + $doNetCredit - $directPaymentsTotal - $ownerAllocatedTotal, 2);
    }

    public function isPrepaidMode(): bool
    {
        return $this->billing_mode === 'prepaid_trips';
    }

    public function prepaidTripsRemaining(): int
    {
        return max(0, (int) $this->prepaid_trips_total - (int) $this->prepaid_trips_used);
    }
}
