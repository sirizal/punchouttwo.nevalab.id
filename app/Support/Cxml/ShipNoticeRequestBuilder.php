<?php

namespace App\Support\Cxml;

use App\Models\CoupaShipNotice;
use App\Models\PunchoutConnection;

final class ShipNoticeRequestBuilder
{
    public static function build(PunchoutConnection $connection, CoupaShipNotice $notice): string
    {
        $order = $notice->order;
        $writer = CxmlEnvelope::outbound($connection, (string) config('coupa.dtd.ship_notice'));

        $writer->open('Request', ['deploymentMode' => $connection->environment->value]);
        $writer->open('ShipNoticeRequest');

        $writer->open('ShipNoticeHeader', [
            'shipmentID' => $notice->shipment_id,
            'noticeDate' => now()->toIso8601String(),
            'shipmentDate' => $notice->shipped_at?->toIso8601String(),
        ])->close();

        if (filled($notice->carrier) || filled($notice->tracking_number)) {
            $writer->open('ShipControl');

            if (filled($notice->carrier)) {
                $writer->element('CarrierIdentifier', $notice->carrier, ['domain' => 'companyName']);
            }

            if (filled($notice->tracking_number)) {
                $writer->element('ShipmentIdentifier', $notice->tracking_number);
            }

            $writer->close();
        }

        $writer->open('ShipNoticePortion');
        $writer->open('OrderReference', [
            'orderID' => $order->order_id,
            'orderDate' => $order->order_date?->toIso8601String(),
        ]);
        $writer->element('DocumentReference', null, ['payloadID' => $order->payload_id ?? $order->order_id]);
        $writer->close();

        foreach ($notice->lines as $line) {
            $orderLine = $line->orderLine;

            $writer->open('ShipNoticeItem', [
                'lineNumber' => (string) ($orderLine?->line_number ?? 0),
                'quantity' => Cxml::quantity((float) $line->quantity),
            ]);
            $writer->element('UnitOfMeasure', $line->uom ?: $orderLine?->uom ?: 'EA');
            $writer->close();
        }

        $writer->close();
        $writer->close();
        $writer->close();

        return $writer->toXml();
    }
}
