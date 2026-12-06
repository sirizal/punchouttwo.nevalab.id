<?php

namespace App\Services\Coupa;

use App\Models\PunchoutConnection;
use App\Support\Cxml\Credential;
use RuntimeException;

final class CoupaConnectionResolver
{
    /**
     * Resolve the active connection for a deployment mode. When From/To
     * credentials are supplied, only a connection with matching buyer and
     * supplier identities is accepted.
     */
    public function resolve(
        string $deploymentMode,
        ?Credential $from = null,
        ?Credential $to = null,
    ): ?PunchoutConnection {
        $candidates = PunchoutConnection::query()
            ->active()
            ->where('environment', $deploymentMode)
            ->latest('id')
            ->get();

        if ($candidates->isEmpty()) {
            $candidates = PunchoutConnection::query()
                ->active()
                ->latest('id')
                ->get();
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($from === null || $to === null) {
            return $candidates->first();
        }

        return $candidates->first(
            fn (PunchoutConnection $connection): bool => $from->matches($connection->buyer_domain, $connection->buyer_identity)
                && $to->matches($connection->supplier_domain, $connection->supplier_identity)
        );
    }

    public function resolveOrFail(?string $deploymentMode = null): PunchoutConnection
    {
        $connection = $this->resolve($deploymentMode ?? (string) config('coupa.deployment_mode', 'test'));

        if ($connection === null) {
            throw new RuntimeException('Koneksi Coupa aktif belum dikonfigurasi.');
        }

        return $connection;
    }
}
