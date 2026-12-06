<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'admin.name' => 'Administrator',
        'admin.email' => 'admin@karcher.test',
        'admin.password' => 'password',
    ]);
});

it('creates an admin user that can access the panel', function () {
    $this->seed(AdminUserSeeder::class);

    $user = User::query()->where('email', 'admin@karcher.test')->firstOrFail();

    expect($user->is_admin)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

it('uses the configured credentials', function () {
    config([
        'admin.name' => 'Ops Admin',
        'admin.email' => 'ops@karcher.test',
        'admin.password' => 'super-secret',
    ]);

    $this->seed(AdminUserSeeder::class);

    $user = User::query()->where('email', 'ops@karcher.test')->firstOrFail();

    expect($user->name)->toBe('Ops Admin')
        ->and(Hash::check('super-secret', $user->password))->toBeTrue();
});

it('is idempotent when seeded repeatedly', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('email', 'admin@karcher.test')->count())->toBe(1);
});
