<?php

namespace App\Support\Cxml;

use App\Models\CoupaOrder;
use App\Models\PunchoutConnection;

final class ConfirmationRequestBuilder
{
    public static function build(PunchoutConnection $connection, CoupaOrder $order, ?string $confirmId = null): string
    {
        $writer = CxmlEnvelope::outbound($connection, (string) config('coupa.dtd.confirmation'));

        $writer->open('Request', ['deploymentMode' => $connection->environment->value])
            ->open('ConfirmationRequest')
            ->open('ConfirmationHeader', [
                'type' => 'accept',
                'noticeDate' => now()->toIso8601String(),
                'confirmID' => $confirmId ?? 'CONF-'.$order->order_id,
                'operation' => 'new',
            ])
            ->open('Total')->money($order->total, $order->currency)->close()
            ->close()
            ->open('OrderReference', [
                'orderID' => $order->order_id,
                'orderDate' => $order->order_date?->toIso8601String(),
            ])
            ->element('DocumentReference', null, ['payloadID' => $order->payload_id ?? $order->order_id])
            ->close();

        foreach ($order->lines as $line) {
            $writer->open('ConfirmationItem', [
                'lineNumber' => (string) $line->line_number,
                'quantity' => Cxml::quantity((float) $line->quantity),
            ])
                ->element('UnitOfMeasure', $line->uom ?: 'EA')
                ->open('ConfirmationStatus', [
                    'quantity' => Cxml::quantity((float) $line->quantity),
                    'type' => 'accept',
                    'deliveryDate' => $line->promised_date?->toIso8601String(),
                ])
                ->element('UnitOfMeasure', $line->uom ?: 'EA')
                ->open('UnitPrice')->money($line->unit_price, $order->currency)->close()
                ->close()
                ->close();
        }

        $writer->close()
            ->close();

        return $writer->toXml();
    }
}
