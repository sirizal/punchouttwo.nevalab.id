<?php

namespace Database\Seeders;

use App\Enums\CoupaEnvironment;
use App\Models\PunchoutConnection;
use Illuminate\Database\Seeder;

class CoupaConnectionSeeder extends Seeder
{
    /**
     * Seed the Coupa PunchOut connection used for the ISS Indonesia sandbox.
     *
     * Idempotent: re-running updates the existing connection by name.
     */
    public function run(): void
    {
        $seed = (array) config('coupa.seed');

        PunchoutConnection::query()->updateOrCreate(
            ['name' => $seed['name']],
            [
                'environment' => $seed['environment'] ?? CoupaEnvironment::Test,
                'buyer_identity' => $seed['buyer_identity'],
                'buyer_domain' => $seed['buyer_domain'],
                'supplier_identity' => $seed['supplier_identity'],
                'supplier_domain' => $seed['supplier_domain'],
                'shared_secret' => $seed['shared_secret'],
                'coupa_base_url' => $seed['coupa_base_url'],
                'allowed_return_hosts' => (array) config('coupa.allowed_return_hosts', []),
                'logo_path' => config('coupa.logo_path'),
                'is_active' => true,
            ],
        );
    }
}
