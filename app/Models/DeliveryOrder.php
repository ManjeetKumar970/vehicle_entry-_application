<?php

namespace App\Models;

use App\Enums\DoStatus;
use App\Enums\LoadClass;
use App\Enums\PaymentMode;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DeliveryOrder extends Model
{
    use BelongsToCompany, LogsActivity;

    protected $fillable = [
        'company_id',
        'do_no',
        'do_date',
        'do_time',
        'do_at',
        'vehicle_id',
        'vehicle_code',
        'vehicle_number',
        'tyre',
        'vehicle_type',
        'owner_id',
        'owner_name',
        'driver_name',
        'mobile',
        'load_class',
        'load_sequence',
        'trip_no',
        'rotation_no',
        'hours_since_last_do',
        'rotation_started_at',
        'rotation_expires_at',
        'is_prepaid_trip',
        'prepaid_trip_index',
        'prepaid_trips_remaining',
        'amount',
        'payment_mode',
        'cash_amount',
        'online_amount',
        'online_reference',
        'received_amount',
        'loading_place',
        'party_name',
        'material',
        'quantity',
        'unit',
        'note',
        'status',
        'cancel_reason',
        'cancelled_by',
        'cancelled_at',
        'amount_overridden',
        'override_reason',
        'idempotency_key',
        'site_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'do_date' => 'date',
            'do_at' => 'datetime',
            'tyre' => 'integer',
            'load_class' => LoadClass::class,
            'load_sequence' => 'integer',
            'trip_no' => 'integer',
            'rotation_no' => 'integer',
            'hours_since_last_do' => 'decimal:2',
            'rotation_started_at' => 'datetime',
            'rotation_expires_at' => 'datetime',
            'is_prepaid_trip' => 'boolean',
            'prepaid_trip_index' => 'integer',
            'prepaid_trips_remaining' => 'integer',
            'amount' => 'decimal:2',
            'payment_mode' => PaymentMode::class,
            'cash_amount' => 'decimal:2',
            'online_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'quantity' => 'decimal:2',
            'status' => DoStatus::class,
            'cancelled_at' => 'datetime',
            'amount_overridden' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('dos')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $e) => "DO {$this->do_no} {$e}");
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class)->withTrashed();
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', DoStatus::Active->value);
    }

    public function allocatedAmount(): float
    {
        if ($this->relationLoaded('allocations')) {
            return round((float) $this->allocations->sum('amount'), 2);
        }

        return round((float) $this->allocations()->sum('amount'), 2);
    }

    public function outstanding(): float
    {
        if ($this->status === DoStatus::Cancelled) {
            return 0.00;
        }

        $outstanding = (float) $this->amount - (float) $this->received_amount - $this->allocatedAmount();

        return max(0.00, round($outstanding, 2));
    }

    public function tripLabel(): string
    {
        return self::formatOrdinalTrip(max(1, (int) ($this->load_sequence ?: $this->trip_no ?: 1)));
    }

    public static function formatOrdinalTrip(int $number): string
    {
        $n = max(1, $number);
        $mod100 = $n % 100;
        $suffix = match (true) {
            $mod100 >= 11 && $mod100 <= 13 => 'th',
            $n % 10 === 1 => 'st',
            $n % 10 === 2 => 'nd',
            $n % 10 === 3 => 'rd',
            default => 'th',
        };

        return "{$n}{$suffix} Trip";
    }
}
