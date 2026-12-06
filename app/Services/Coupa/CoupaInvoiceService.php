<?php

namespace App\Services\Coupa;

use App\Enums\CoupaDocumentStatus;
use App\Enums\CoupaOrderStatus;
use App\Models\CoupaInvoice;
use App\Models\CoupaOrder;
use App\Support\Coupa\CoupaResponse;
use App\Support\Cxml\InvoiceDetailRequestBuilder;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class CoupaInvoiceService
{
    public function __construct(
        private readonly CoupaConnectionResolver $resolver,
        private readonly CoupaClient $client,
    ) {}

    /**
     * @param  array<int, array{order_line_id: int, quantity?: float, unit_price?: float}>|null  $lines
     */
    public function create(
        CoupaOrder $order,
        string $invoiceNumber,
        ?CarbonInterface $invoiceDate = null,
        ?array $lines = null,
    ): CoupaInvoice {
        return DB::transaction(function () use ($order, $invoiceNumber, $invoiceDate, $lines): CoupaInvoice {
            $order->loadMissing('lines');

            $invoice = $order->invoices()->create([
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate ?? now(),
                'status' => CoupaDocumentStatus::Draft,
                'subtotal' => 0,
                'total' => 0,
                'currency' => $order->currency,
            ]);

            $source = $lines ?? $order->lines
                ->map(fn ($line): array => [
                    'order_line_id' => $line->id,
                    'quantity' => (float) $line->quantity,
                    'unit_price' => (float) $line->unit_price,
                ])
                ->all();

            $subtotal = 0.0;

            foreach ($source as $line) {
                $orderLine = $order->lines->firstWhere('id', (int) $line['order_line_id']);
                $quantity = (float) ($line['quantity'] ?? $orderLine?->quantity ?? 0);
                $unitPrice = (float) ($line['unit_price'] ?? $orderLine?->unit_price ?? 0);
                $lineTotal = round($quantity * $unitPrice, 2);
                $subtotal += $lineTotal;

                $invoice->lines()->create([
                    'coupa_order_line_id' => $orderLine?->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            $invoice->forceFill([
                'subtotal' => $subtotal,
                'total' => $subtotal,
            ])->save();

            return $invoice->load('lines.orderLine');
        });
    }

    public function send(CoupaInvoice $invoice): CoupaResponse
    {
        $invoice->loadMissing(['order', 'lines.orderLine']);

        $connection = $this->resolver->resolveOrFail($invoice->order->deployment_mode);
        $payload = InvoiceDetailRequestBuilder::build($connection, $invoice);

        $invoice->forceFill([
            'status' => CoupaDocumentStatus::Queued,
            'payload' => $payload,
            'error_message' => null,
        ])->save();

        $response = $this->client->post(
            $connection,
            (string) config('coupa.endpoints.invoice'),
            'InvoiceDetailRequest',
            $payload,
            $invoice,
        );

        if (! $response->successful()) {
            $invoice->forceFill([
                'status' => CoupaDocumentStatus::Failed,
                'response_body' => $response->body,
                'error_message' => 'Coupa menolak invoice: HTTP '.$response->status(),
            ])->save();

            throw new RuntimeException('Coupa menolak invoice: HTTP '.$response->status());
        }

        $invoice->forceFill([
            'status' => CoupaDocumentStatus::Sent,
            'response_body' => $response->body,
            'error_message' => null,
            'sent_at' => now(),
        ])->save();

        $invoice->order->forceFill(['status' => CoupaOrderStatus::Invoiced])->save();

        return $response;
    }
}
