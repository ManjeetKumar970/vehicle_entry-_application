<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->input('search'));
        $roleFilter = trim((string) $request->input('role'));
        $statusFilter = $request->input('status');

        $actor = $request->user();

        $users = User::query()
            ->with(['roles', 'permissions', 'company'])
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('company_id', $actor->company_id))
            ->when($actor->isSuperAdmin() && TenantContext::id() !== null && ! $request->boolean('all_companies'), function ($q) {
                $q->where(function ($sub) {
                    $sub->where('company_id', TenantContext::id())->orWhereNull('company_id');
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter) {
                $query->role($roleFilter);
            })
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $roles = Role::query()->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles', 'search', 'roleFilter', 'statusFilter'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        $roles = Role::query()->with('permissions')->orderBy('name')->get();
        $modules = PermissionCatalog::MODULES;
        $actions = PermissionCatalog::ACTIONS;
        $specialPermissions = PermissionCatalog::SPECIAL_PERMISSIONS;
        $rolePermissionsMap = $roles->mapWithKeys(fn (Role $r) => [
            $r->name => $r->permissions->pluck('name')->values()->all(),
        ])->all();

        return view('admin.users.create', compact(
            'roles',
            'modules',
            'actions',
            'specialPermissions',
            'rolePermissionsMap'
        ));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request) {
            $actor = $request->user();
            $companyId = $actor->isSuperAdmin() ? TenantContext::id() : $actor->company_id;

            $user = User::create([
                'company_id' => $companyId,
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make($validated['password']),
                'is_active' => $request->boolean('is_active', true),
                'must_change_password' => $request->boolean('must_change_password', true),
            ]);

            $user->syncRoles([$validated['role']]);

            $directPermissions = $this->extraDirectPermissions($validated['role'], $validated['permissions'] ?? []);
            $user->syncPermissions($directPermissions);

            activity('permissions')
                ->causedBy($request->user())
                ->performedOn($user)
                ->withProperties([
                    'role' => $validated['role'],
                    'direct_permissions' => $directPermissions,
                ])
                ->event('assigned')
                ->log("Created user {$user->username} with role {$validated['role']}");

            return $user;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('users.index')
            ->with('success', __('app.user_created', ['username' => $user->username]));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $user->load(['roles', 'permissions']);
        $roles = Role::query()->with('permissions')->orderBy('name')->get();
        $modules = PermissionCatalog::MODULES;
        $actions = PermissionCatalog::ACTIONS;
        $specialPermissions = PermissionCatalog::SPECIAL_PERMISSIONS;
        $rolePermissionsMap = $roles->mapWithKeys(fn (Role $r) => [
            $r->name => $r->permissions->pluck('name')->values()->all(),
        ])->all();
        $effectivePermissions = $user->getAllPermissions()->pluck('name')->values()->all();

        return view('admin.users.edit', compact(
            'user',
            'roles',
            'modules',
            'actions',
            'specialPermissions',
            'rolePermissionsMap',
            'effectivePermissions'
        ));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validated();
        $wasAdmin = $user->isAdmin();

        // Admin cannot be deactivated or stripped of Admin role
        $newRole = $wasAdmin ? 'Admin' : $validated['role'];
        $newActive = $wasAdmin ? true : $request->boolean('is_active');

        $oldRoles = $user->getRoleNames()->values()->all();
        $oldDirect = $user->getDirectPermissions()->pluck('name')->values()->all();

        DB::transaction(function () use ($user, $validated, $newRole, $newActive, $request, $oldRoles, $oldDirect) {
            $user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'is_active' => $newActive,
                'must_change_password' => $request->boolean('must_change_password'),
            ]);

            $user->syncRoles([$newRole]);

            $directPermissions = $newRole === 'Admin'
                ? []
                : $this->extraDirectPermissions($newRole, $validated['permissions'] ?? []);
            $user->syncPermissions($directPermissions);

            if ($oldRoles !== [$newRole] || $oldDirect !== $directPermissions) {
                activity('permissions')
                    ->causedBy($request->user())
                    ->performedOn($user)
                    ->withProperties([
                        'old_roles' => $oldRoles,
                        'new_roles' => [$newRole],
                        'old_direct_permissions' => $oldDirect,
                        'new_direct_permissions' => $directPermissions,
                    ])
                    ->event('updated')
                    ->log("Updated role/permissions for {$user->username}");
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('users.index')
            ->with('success', __('app.user_updated', ['username' => $user->username]));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', __('app.user_status_updated', ['username' => $user->username]));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('resetPassword', $user);

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => $request->boolean('must_change_password', true),
        ])->save();

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->event('password_reset')
            ->log("Admin reset password for {$user->username}");

        return back()->with('success', __('app.user_password_reset', ['username' => $user->username]));
    }

    /**
     * Store only permissions explicitly granted beyond the selected role's baseline.
     *
     * @param  list<string>  $checkedPermissions
     * @return list<string>
     */
    private function extraDirectPermissions(string $roleName, array $checkedPermissions): array
    {
        $role = Role::findByName($roleName, 'web');
        $rolePermissions = $role->permissions->pluck('name')->all();

        return array_values(array_diff($checkedPermissions, $rolePermissions));
    }
}
