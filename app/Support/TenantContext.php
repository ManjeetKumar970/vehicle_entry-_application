<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;

/**
 * Holds the active company tenant ID for the current request or CLI operation.
 */
final class TenantContext
{
    private static ?int $companyId = null;

    public static function set(?int $companyId): void
    {
        self::$companyId = $companyId;
    }

    public static function id(): ?int
    {
        return self::$companyId;
    }

    public static function company(): ?Company
    {
        return self::$companyId ? Company::query()->find(self::$companyId) : null;
    }

    public static function clear(): void
    {
        self::$companyId = null;
    }

    /**
     * Resolve and activate company context for an authenticated web user.
     */
    public static function resolveForUser(?User $user): ?int
    {
        if (! $user) {
            self::clear();

            return null;
        }

        if ($user->company_id !== null) {
            self::set((int) $user->company_id);

            return self::$companyId;
        }

        // Platform Super Admin: use switched session company or first active company.
        $sessionId = session()?->get('active_company_id');
        if ($sessionId && Company::query()->whereKey((int) $sessionId)->exists()) {
            self::set((int) $sessionId);

            return self::$companyId;
        }

        $firstId = Company::query()->orderBy('id')->value('id');
        self::set($firstId ? (int) $firstId : null);

        return self::$companyId;
    }
}
