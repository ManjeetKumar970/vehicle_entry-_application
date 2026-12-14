<?php

namespace App\Http\Controllers;

use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function index(): View
    {
        $this->authorizeView();

        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->orderBy('id')
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:roles,name'],
        ]);

        $role = DB::transaction(function () use ($validated, $request) {
            $role = Role::create([
                'name' => trim($validated['name']),
                'guard_name' => 'web',
            ]);

            activity('permissions')
                ->causedBy($request->user())
                ->performedOn($role)
                ->withProperties(['role' => $role->name])
                ->event('role_created')
                ->log("Created custom role '{$role->name}'");

            return $role;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.edit', $role)
            ->with('success', __('app.role_created', ['role' => $role->name]));
    }

    public function edit(Role $role): View
    {
        $this->authorizeView();

        $role->load('permissions');
        $modules = PermissionCatalog::MODULES;
        $actions = PermissionCatalog::ACTIONS;
        $specialPermissions = PermissionCatalog::SPECIAL_PERMISSIONS;
        $assigned = $role->permissions->pluck('name')->all();
        $isLockedAdmin = $role->name === 'Admin';

        return view('admin.roles.edit', compact(
            'role',
            'modules',
            'actions',
            'specialPermissions',
            'assigned',
            'isLockedAdmin'
        ));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        if ($role->name === 'Admin') {
            return back()->with('error', __('app.admin_role_locked'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $newPermissions = array_values($validated['permissions'] ?? []);
        $oldPermissions = $role->permissions()->pluck('name')->values()->all();

        DB::transaction(function () use ($role, $validated, $newPermissions, $oldPermissions, $request) {
            if (! in_array($role->name, array_keys(PermissionCatalog::rolePresets()), true)) {
                $role->update(['name' => trim($validated['name'])]);
            }

            $role->syncPermissions($newPermissions);

            activity('permissions')
                ->causedBy($request->user())
                ->performedOn($role)
                ->withProperties([
                    'role' => $role->name,
                    'added' => array_values(array_diff($newPermissions, $oldPermissions)),
                    'removed' => array_values(array_diff($oldPermissions, $newPermissions)),
                ])
                ->event('role_permissions_updated')
                ->log("Updated permissions for role '{$role->name}'");
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.edit', $role)
            ->with('success', __('app.permissions_updated'));
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }
}
