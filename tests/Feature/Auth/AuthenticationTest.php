<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('login screen can be rendered', function () {
    $this->get('/login')->assertStatus(200);
});

test('users can authenticate using username or email', function () {
    $user = User::factory()->create(['username' => 'operator1', 'email' => 'op1@example.com']);
    $user->assignRole('Operator');

    $response = $this->post('/login', [
        'login' => 'operator1',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull();
    expect($user->last_login_ip)->not->toBeNull();

    $this->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post('/login', [
        'login' => 'op1@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));
});

test('inactive user cannot authenticate and existing session is invalidated', function () {
    $user = User::factory()->inactive()->create(['username' => 'blockeduser']);
    $user->assignRole('Viewer');

    $this->post('/login', [
        'login' => 'blockeduser',
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();

    $active = User::factory()->create(['username' => 'soonblocked']);
    $active->assignRole('Viewer');
    $this->actingAs($active);
    $active->update(['is_active' => false]);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('login is rate limited after 5 failed attempts', function () {
    $user = User::factory()->create(['username' => 'ratelimited']);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['login' => 'ratelimited', 'password' => 'wrong']);
    }

    $this->post('/login', ['login' => 'ratelimited', 'password' => 'wrong'])
        ->assertSessionHasErrors('login');

    RateLimiter::clear('ratelimited|127.0.0.1');
});

test('users with must_change_password are forced to update password before accessing dashboard', function () {
    $user = User::factory()->mustChangePassword()->create(['username' => 'tempuser']);
    $user->assignRole('Operator');

    $this->post('/login', [
        'login' => 'tempuser',
        'password' => 'password',
    ])->assertRedirect(route('password.force.edit'));

    $this->get('/dashboard')->assertRedirect(route('password.force.edit'));

    $this->put('/force-password-change', [
        'current_password' => 'password',
        'password' => 'SecurePass123',
        'password_confirmation' => 'SecurePass123',
    ])->assertRedirect(route('dashboard'));

    expect($user->refresh()->must_change_password)->toBeFalse();
});
