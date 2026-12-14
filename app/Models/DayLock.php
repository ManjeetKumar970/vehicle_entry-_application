<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DayLock extends Model
{
    use BelongsToCompany, LogsActivity;

    protected $fillable = [
        'company_id',
        'lock_date',
        'site_id',
        'locked_by',
        'locked_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'lock_date' => 'date',
            'locked_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('day_locks')
            ->logFillable()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $e) => "Day lock {$this->lock_date?->format('Y-m-d')} {$e}");
    }

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public static function isDateLocked(string $date): bool
    {
        return static::query()->whereDate('lock_date', $date)->exists();
    }
}
