<?php

namespace App\Services\Coupa;

use App\Enums\PunchOutSessionStatus;
use App\Models\PunchoutSession;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PunchOutSessionService
{
    /**
     * Validate a StartPage token and mark the session active.
     */
    public function open(string $token): PunchoutSession
    {
        $session = PunchoutSession::query()
            ->with('connection')
            ->where('token', $token)
            ->first();

        if ($session === null) {
            throw new NotFoundHttpException('Sesi PunchOut tidak ditemukan.');
        }

        if ($session->isReturned()) {
            throw new GoneHttpException('Sesi PunchOut sudah dikembalikan ke Coupa.');
        }

        if (! $session->connection?->is_active) {
            throw new AccessDeniedHttpException('Koneksi Coupa tidak aktif.');
        }

        if ($session->isExpired()) {
            $session->forceFill(['status' => PunchOutSessionStatus::Expired])->save();

            throw new GoneHttpException('Sesi PunchOut sudah kedaluwarsa.');
        }

        if ($session->status === PunchOutSessionStatus::Pending) {
            $session->forceFill([
                'status' => PunchOutSessionStatus::Active,
                'started_at' => now(),
            ])->save();
        }

        return $session;
    }

    /**
     * Bind the PunchOut session to the browser session.
     */
    public function bind(PunchoutSession $session): void
    {
        Session::regenerate();
        Session::put('punchout_session_id', $session->id);
        Session::forget('punchout_cart');
    }

    public function release(PunchoutSession $session): void
    {
        Session::forget('punchout_session_id');
        Session::forget('punchout_cart');
    }

    public function markReturned(PunchoutSession $session): void
    {
        $session->forceFill([
            'status' => PunchOutSessionStatus::Returned,
            'returned_at' => now(),
        ])->save();
    }
}
