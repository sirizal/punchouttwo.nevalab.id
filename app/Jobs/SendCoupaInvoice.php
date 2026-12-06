<?php

namespace App\Jobs;

use App\Models\CoupaInvoice;
use App\Services\Coupa\CoupaInvoiceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendCoupaInvoice implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $invoiceId,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600, 7200];
    }

    public function handle(CoupaInvoiceService $service): void
    {
        $invoice = CoupaInvoice::query()->find($this->invoiceId);

        if ($invoice === null) {
            return;
        }

        $service->send($invoice);
    }
}
