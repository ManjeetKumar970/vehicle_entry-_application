<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $companyId = TenantContext::id() ?? 0;

        return Cache::rememberForever("setting:{$companyId}:{$key}", function () use ($key, $default, $companyId) {
            $query = static::withoutGlobalScope('company')->where('key', $key);
            $companyId > 0 ? $query->where('company_id', $companyId) : $query->whereNull('company_id');

            return $query->value('value') ?? $default;
        });
    }

    public static function setValue(string $key, mixed $value, ?int $companyId = null): void
    {
        $cid = $companyId ?? TenantContext::id();

        static::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $cid, 'key' => $key],
            ['value' => is_null($value) ? null : (string) $value]
        );

        Cache::forget('setting:'.($cid ?? 0).":{$key}");
    }

    public static function allAsMap(): array
    {
        return static::query()->pluck('value', 'key')->all();
    }
}
