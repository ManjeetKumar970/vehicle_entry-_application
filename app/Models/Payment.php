<?php

namespace App\Models;

use App\Enums\CollectionMode;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Payment extends Model
{
    use BelongsToCompany, LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id',
        'receipt_no',
        'pay_date',
        'vehicle_id',
        'owner_id',
        'amount',
        'discount_amount',
        'mode',
        'reference',
        'note',
        'unallocated_amount',
        'site_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'pay_date' => 'date',
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'mode' => CollectionMode::class,
            'unallocated_amount' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('payments')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $e) => "Payment {$this->receipt_no} {$e}");
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class)->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function settledAmount(): float
    {
        return round((float) $this->amount + (float) $this->discount_amount, 2);
    }

    public function isOwnerLevel(): bool
    {
        return $this->vehicle_id === null && $this->owner_id !== null;
    }
}
