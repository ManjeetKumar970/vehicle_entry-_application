<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class PkInstallCommand extends Command
{
    protected $signature = 'pk:install
                            {--name=P.K. Construction Admin : Admin display name}
                            {--username=admin : Admin login username}
                            {--email=admin@pkconstruction.local : Admin email address}
                            {--password= : Admin password (defaults to Admin@12345)}';

    protected $description = 'Initialize roles, permissions, settings, default rates, expense categories, and primary Admin user';

    public function handle(): int
    {
        $this->info('Setting up P.K. Construction DO & Khata System...');

        $this->call(DatabaseSeeder::class);

        $username = strtolower(trim((string) $this->option('username')));
        $email = trim((string) $this->option('email'));
        $name = trim((string) $this->option('name'));
        $password = (string) ($this->option('password') ?: 'Admin@12345');

        $admin = User::query()->where('username', $username)->first();

        if (! $admin) {
            $admin = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'password' => Hash::make($password),
                'is_active' => true,
                'must_change_password' => $password === 'Admin@12345',
                'email_verified_at' => now(),
            ]);
            $this->info("Created Admin user: {$username}");
        } else {
            $admin->update([
                'name' => $name,
                'is_active' => true,
            ]);
            $this->info("Updated existing Admin user: {$username}");
        }

        if (! $admin->hasRole('Admin')) {
            $admin->assignRole('Admin');
        }

        $this->newLine();
        $this->table(
            ['Field', 'Value'],
            [
                ['URL', config('app.url')],
                ['Username', $admin->username],
                ['Email', $admin->email ?? '-'],
                ['Password', $this->option('password') ? '(as provided)' : 'Admin@12345 (change on first login)'],
                ['Role', 'Admin'],
            ]
        );

        return self::SUCCESS;
    }
}
