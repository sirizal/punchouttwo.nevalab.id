<?php

namespace App\Jobs;

use App\Models\CoupaOrder;
use App\Services\Coupa\CoupaConfirmationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendCoupaConfirmation implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $orderId,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600, 7200];
    }

    public function handle(CoupaConfirmationService $service): void
    {
        $order = CoupaOrder::query()->find($this->orderId);

        if ($order === null) {
            return;
        }

        $service->send($order);
    }
}
