<?php

namespace App\Support\Coupa;

use App\Models\PunchoutSession;

final class PunchOutSetupResult
{
    public function __construct(
        public readonly string $startPageUrl,
        public readonly PunchoutSession $session,
    ) {}
}
