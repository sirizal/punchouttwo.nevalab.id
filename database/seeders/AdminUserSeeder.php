<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates (or resets) the initial Filament administrator.
 *
 * The `is_admin` flag is what User::canAccessPanel() checks, and the
 * migration only grants it to users that already exist, so a fresh database
 * needs this seeder before anyone can sign in to /catalog.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('admin.name', 'Administrator');
        $email = (string) config('admin.email', 'admin@karcher.test');
        $password = (string) config('admin.password');

        if (app()->isProduction() && ($password === '' || $password === 'password')) {
            throw new RuntimeException(
                'Set ADMIN_PASSWORD to a strong value before seeding in production.',
            );
        }

        if ($password === '') {
            $password = 'password';
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'email_verified_at' => now(),
                'is_admin' => true,
            ],
        );

        $this->command?->info("Admin user ready: {$user->email}");
    }
}
