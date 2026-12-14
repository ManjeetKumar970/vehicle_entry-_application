<?php

namespace App\Support;

/**
 * Single source of truth for application modules, permission matrix, and default role presets.
 */
final class PermissionCatalog
{
    /**
     * Standard CRUD actions per module.
     */
    public const ACTIONS = ['view', 'add', 'edit', 'delete'];

    /**
     * Application modules shown in the permission matrix.
     */
    public const MODULES = [
        'dashboard',
        'vehicles',
        'dos',
        'payments',
        'ledger',
        'rates',
        'expenses',
        'reports',
        'backup',
        'users',
    ];

    /**
     * Special granular permissions outside the standard 4-action grid.
     */
    public const SPECIAL_PERMISSIONS = [
        'do.override_amount',
        'do.cancel',
        'day.lock',
    ];

    /**
     * Return every permission name that must exist in the database.
     *
     * @return list<string>
     */
    public static function allPermissionNames(): array
    {
        $names = [];

        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $names[] = "{$module}.{$action}";
            }
        }

        return array_values(array_merge($names, self::SPECIAL_PERMISSIONS));
    }

    /**
     * Default role presets matching business rules.
     *
     * @return array<string, list<string>>
     */
    public static function rolePresets(): array
    {
        $all = self::allPermissionNames();

        return [
            'Admin' => $all,
            'Manager' => [
                'dashboard.view',
                'vehicles.view', 'vehicles.add', 'vehicles.edit', 'vehicles.delete',
                'dos.view', 'dos.add', 'dos.edit', 'dos.delete', 'do.cancel',
                'payments.view', 'payments.add', 'payments.edit', 'payments.delete',
                'ledger.view',
                'rates.view', 'rates.edit',
                'expenses.view', 'expenses.add', 'expenses.edit', 'expenses.delete',
                'reports.view',
            ],
            'Operator' => [
                'dashboard.view',
                'vehicles.view',
                'dos.view', 'dos.add',
            ],
            'Accountant' => [
                'dashboard.view',
                'dos.view',
                'payments.view', 'payments.add', 'payments.edit', 'payments.delete',
                'ledger.view',
                'expenses.view', 'expenses.add', 'expenses.edit', 'expenses.delete',
                'reports.view',
            ],
            'Viewer' => [
                'dashboard.view',
                'vehicles.view',
                'dos.view',
                'payments.view',
                'ledger.view',
                'rates.view',
                'expenses.view',
                'reports.view',
            ],
        ];
    }
}
