<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('role permissions are enforced on server side for user management and audit log', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Operator');

    $this->actingAs($operator)->get('/dashboard')->assertOk();
    $this->actingAs($operator)->get('/admin/users')->assertForbidden();
    $this->actingAs($operator)->get('/admin/roles')->assertForbidden();
    $this->actingAs($operator)->get('/admin/audit-logs')->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/roles')->assertOk();
    $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
});

test('admin can create user with role preset and custom role and audit log captures changes', function () {
    $admin = User::factory()->create(['username' => 'chiefadmin']);
    $admin->assignRole('Admin');

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Ramesh Operator',
        'username' => 'ramesh_op',
        'email' => 'ramesh@pk.test',
        'password' => 'Operator123',
        'password_confirmation' => 'Operator123',
        'role' => 'Operator',
        'is_active' => 1,
        'must_change_password' => 1,
        'permissions' => ['dashboard.view', 'vehicles.view', 'dos.view', 'dos.add', 'rates.view'],
    ])->assertRedirect(route('users.index'));

    $created = User::where('username', 'ramesh_op')->firstOrFail();
    expect($created->hasRole('Operator'))->toBeTrue();
    expect($created->can('dos.add'))->toBeTrue();
    expect($created->can('rates.view'))->toBeTrue();
    expect($created->can('users.view'))->toBeFalse();

    $this->actingAs($admin)->post('/admin/roles', [
        'name' => 'Ghat Supervisor',
    ])->assertRedirect();

    $customRole = Role::where('name', 'Ghat Supervisor')->firstOrFail();
    $this->actingAs($admin)->put("/admin/roles/{$customRole->id}", [
        'name' => 'Ghat Supervisor',
        'permissions' => ['dashboard.view', 'vehicles.view', 'dos.view'],
    ])->assertRedirect();

    expect($customRole->refresh()->hasPermissionTo('vehicles.view'))->toBeTrue();
    expect(Activity::where('log_name', 'permissions')->count())->toBeGreaterThanOrEqual(2);
});

test('admin user cannot be deactivated and admin role permissions cannot be reduced', function () {
    $admin = User::factory()->create(['username' => 'rootadmin']);
    $admin->assignRole('Admin');
    $otherAdmin = User::factory()->create(['username' => 'secondadmin']);
    $otherAdmin->assignRole('Admin');

    $this->actingAs($otherAdmin)
        ->patch("/admin/users/{$admin->id}/toggle-active")
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();

    $adminRole = Role::findByName('Admin', 'web');
    $this->actingAs($otherAdmin)
        ->put("/admin/roles/{$adminRole->id}", [
            'name' => 'Admin',
            'permissions' => ['dashboard.view'],
        ])
        ->assertSessionHas('error');

    expect($adminRole->refresh()->permissions()->count())->toBeGreaterThan(10);
});

test('pk install command initializes roles and admin user', function () {
    $this->artisan('pk:install', [
        '--username' => 'pkadmin',
        '--password' => 'PkAdmin999',
    ])->assertExitCode(0);

    $admin = User::where('username', 'pkadmin')->first();
    expect($admin)->not->toBeNull();
    expect($admin->hasRole('Admin'))->toBeTrue();
    expect($admin->is_active)->toBeTrue();
});
