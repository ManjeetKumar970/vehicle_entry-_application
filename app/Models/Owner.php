<?php

namespace App\Models;

use App\Enums\DoStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Owner extends Model
{
    use BelongsToCompany, LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'mobile',
        'address',
        'credit_limit',
        'opening_balance',
        'note',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('owners')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $e): string => "Owner {$this->name} {$e}");
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Compute consolidated net outstanding balance across all vehicles of this owner.
     */
    public function currentOutstanding(): float
    {
        $vehicles = $this->vehicles()->withTrashed()->get(['id', 'opening_balance']);
        $vehicleIds = $vehicles->pluck('id');

        $openingTotal = (float) $this->opening_balance + (float) $vehicles->sum('opening_balance');

        $doNetCredit = (float) DeliveryOrder::query()
            ->where('status', DoStatus::Active->value)
            ->where(function (Builder $query) use ($vehicleIds) {
                $query->where('owner_id', $this->id);
                if ($vehicleIds->isNotEmpty()) {
                    $query->orWhereIn('vehicle_id', $vehicleIds);
                }
            })
            ->selectRaw('COALESCE(SUM(amount - received_amount), 0) as net')
            ->value('net');

        $paymentsTotal = (float) Payment::query()
            ->where(function (Builder $query) use ($vehicleIds) {
                $query->where('owner_id', $this->id);
                if ($vehicleIds->isNotEmpty()) {
                    $query->orWhereIn('vehicle_id', $vehicleIds);
                }
            })
            ->selectRaw('COALESCE(SUM(amount + discount_amount), 0) as settled')
            ->value('settled');

        return round($openingTotal + $doNetCredit - $paymentsTotal, 2);
    }
}
