<?php

namespace App\Services\Coupa;

use App\Enums\CoupaDocumentStatus;
use App\Enums\CoupaOrderStatus;
use App\Models\CoupaOrder;
use App\Models\CoupaShipNotice;
use App\Support\Coupa\CoupaResponse;
use App\Support\Cxml\ShipNoticeRequestBuilder;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class CoupaShipNoticeService
{
    public function __construct(
        private readonly CoupaConnectionResolver $resolver,
        private readonly CoupaClient $client,
    ) {}

    /**
     * @param  array<int, array{order_line_id: int, quantity: float, uom?: string|null}>  $lines
     */
    public function create(
        CoupaOrder $order,
        string $shipmentId,
        ?string $carrier,
        ?string $trackingNumber,
        array $lines,
        ?CarbonInterface $shippedAt = null,
    ): CoupaShipNotice {
        return DB::transaction(function () use ($order, $shipmentId, $carrier, $trackingNumber, $lines, $shippedAt): CoupaShipNotice {
            $order->loadMissing('lines');

            $notice = $order->shipNotices()->create([
                'shipment_id' => $shipmentId,
                'operation' => 'new',
                'status' => CoupaDocumentStatus::Draft,
                'carrier' => $carrier,
                'tracking_number' => $trackingNumber,
                'shipped_at' => $shippedAt ?? now(),
            ]);

            foreach ($lines as $line) {
                $orderLine = $order->lines->firstWhere('id', (int) $line['order_line_id']);

                $notice->lines()->create([
                    'coupa_order_line_id' => $orderLine?->id,
                    'quantity' => (float) $line['quantity'],
                    'uom' => $line['uom'] ?? $orderLine?->uom ?? 'EA',
                ]);
            }

            return $notice->load('lines.orderLine');
        });
    }

    public function send(CoupaShipNotice $notice): CoupaResponse
    {
        $notice->loadMissing(['order', 'lines.orderLine']);

        $connection = $this->resolver->resolveOrFail($notice->order->deployment_mode);
        $payload = ShipNoticeRequestBuilder::build($connection, $notice);

        $notice->forceFill([
            'status' => CoupaDocumentStatus::Queued,
            'payload' => $payload,
            'error_message' => null,
        ])->save();

        $response = $this->client->post(
            $connection,
            (string) config('coupa.endpoints.ship_notice'),
            'ShipNoticeRequest',
            $payload,
            $notice,
        );

        if (! $response->successful()) {
            $notice->forceFill([
                'status' => CoupaDocumentStatus::Failed,
                'response_body' => $response->body,
                'error_message' => 'Coupa menolak ASN: HTTP '.$response->status(),
            ])->save();

            throw new RuntimeException('Coupa menolak ASN: HTTP '.$response->status());
        }

        $notice->forceFill([
            'status' => CoupaDocumentStatus::Sent,
            'response_body' => $response->body,
            'error_message' => null,
        ])->save();

        $notice->order->forceFill(['status' => CoupaOrderStatus::Shipped])->save();

        return $response;
    }
}
