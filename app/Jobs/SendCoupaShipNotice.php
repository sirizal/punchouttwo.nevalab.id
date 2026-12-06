<?php

namespace App\Jobs;

use App\Models\CoupaShipNotice;
use App\Services\Coupa\CoupaShipNoticeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendCoupaShipNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $shipNoticeId,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600, 7200];
    }

    public function handle(CoupaShipNoticeService $service): void
    {
        $notice = CoupaShipNotice::query()->find($this->shipNoticeId);

        if ($notice === null) {
            return;
        }

        $service->send($notice);
    }
}
