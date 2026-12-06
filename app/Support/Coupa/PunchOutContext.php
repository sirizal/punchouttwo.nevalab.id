<?php

namespace App\Support\Coupa;

use App\Enums\PunchOutSessionStatus;
use App\Models\PunchoutSession;

/**
 * Request-scoped access to the active PunchOut session.
 */
final class PunchOutContext
{
    private ?PunchoutSession $session = null;

    private bool $resolved = false;

    public function current(): ?PunchoutSession
    {
        if ($this->resolved) {
            return $this->session;
        }

        $this->resolved = true;

        if (! config('coupa.enabled')) {
            return $this->session = null;
        }

        $id = session('punchout_session_id');

        if (blank($id)) {
            return $this->session = null;
        }

        $session = PunchoutSession::query()
            ->with('connection')
            ->whereKey($id)
            ->where('status', PunchOutSessionStatus::Active)
            ->first();

        if ($session === null || $session->isExpired() || ! $session->connection?->is_active) {
            return $this->session = null;
        }

        return $this->session = $session;
    }

    public function isActive(): bool
    {
        return $this->current() !== null;
    }

    public function isReadOnly(): bool
    {
        return (bool) $this->current()?->isReadOnly();
    }
}
