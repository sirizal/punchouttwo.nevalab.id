<?php

namespace App\Support\Cxml;

use App\Models\PunchoutSession;

final class PunchOutOrderMessageBuilder
{
    /**
     * @param  iterable<int, PunchOutItem>  $items
     */
    public static function build(PunchoutSession $session, iterable $items): string
    {
        $connection = $session->connection;
        $writer = CxmlEnvelope::outbound($connection, (string) config('coupa.dtd.punchout_order'));

        $items = collect($items);
        $total = $items->sum(fn (PunchOutItem $item): float => $item->lineTotal());

        $writer->open('Message', ['deploymentMode' => $connection->environment->value])
            ->open('PunchOutOrderMessage')
            ->element('BuyerCookie', $session->buyer_cookie ?: '')
            ->open('PunchOutOrderMessageHeader', [
                'operationAllowed' => $session->isReadOnly() ? 'inspect' : 'create',
                'quoteStatus' => 'final',
            ])
            ->open('Total')->money($total)->close()
            ->close();

        foreach ($items as $item) {
            $writer->open('ItemIn', ['quantity' => Cxml::quantity($item->quantity)])
                ->open('ItemID')
                ->element('SupplierPartID', $item->supplierPartId);

            if ($item->supplierPartAuxiliaryId !== '') {
                $writer->element('SupplierPartAuxiliaryID', $item->supplierPartAuxiliaryId);
            }

            $writer->close()
                ->open('ItemDetail')
                ->open('UnitPrice')->money($item->unitPrice)->close()
                ->element('Description', $item->description, ['xml:lang' => 'id-ID'])
                ->element('UnitOfMeasure', $item->uom);

            if (filled($item->unspsc)) {
                $writer->element('Classification', $item->unspsc, ['domain' => 'UNSPSC']);
            }

            if (filled($item->manufacturerPartId)) {
                $writer->element('ManufacturerPartID', $item->manufacturerPartId);
            }

            if (filled($item->manufacturerName)) {
                $writer->element('ManufacturerName', $item->manufacturerName);
            }

            $writer->element('LeadTime', (string) $item->leadTime)
                ->close()
                ->close();
        }

        $writer->close()
            ->close();

        return $writer->toXml();
    }
}
