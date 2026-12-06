<?php

namespace App\Support\Cxml;

use App\Models\CoupaInvoice;
use App\Models\PunchoutConnection;

final class InvoiceDetailRequestBuilder
{
    public static function build(PunchoutConnection $connection, CoupaInvoice $invoice): string
    {
        $order = $invoice->order;
        $currency = $invoice->currency ?: (string) config('coupa.currency', 'IDR');
        $writer = CxmlEnvelope::outbound($connection, (string) config('coupa.dtd.invoice'));

        $writer->open('Request', ['deploymentMode' => $connection->environment->value])
            ->open('InvoiceDetailRequest')
            ->open('InvoiceDetailRequestHeader', [
                'invoiceID' => $invoice->invoice_number,
                'invoiceDate' => ($invoice->invoice_date ?? now())->toIso8601String(),
                'operation' => 'new',
                'purpose' => 'standard',
            ])
            ->element('InvoiceDetailHeaderIndicator')
            ->element('InvoiceDetailLineIndicator')
            ->close()
            ->open('InvoiceDetailOrder')
            ->open('InvoiceDetailOrderInfo')
            ->open('OrderReference', [
                'orderID' => $order->order_id,
                'orderDate' => $order->order_date?->toIso8601String(),
            ])
            ->element('DocumentReference', null, ['payloadID' => $order->payload_id ?? $order->order_id])
            ->close()
            ->close();

        foreach ($invoice->lines as $line) {
            $orderLine = $line->orderLine;
            $lineNumber = (string) ($orderLine?->line_number ?? 0);

            $writer->open('InvoiceDetailItem', [
                'invoiceLineNumber' => $lineNumber,
                'quantity' => Cxml::quantity((float) $line->quantity),
            ])
                ->element('UnitOfMeasure', $orderLine?->uom ?: 'EA')
                ->open('UnitPrice')->money($line->unit_price, $currency)->close()
                ->open('InvoiceDetailItemReference', ['lineNumber' => $lineNumber])
                ->open('ItemID')
                ->element('SupplierPartID', (string) $orderLine?->sku)
                ->close()
                ->element('Description', (string) ($orderLine?->description ?? ''), ['xml:lang' => 'en-US'])
                ->close()
                ->open('SubtotalAmount')->money($line->line_total, $currency)->close()
                ->close();
        }

        $writer->close()
            ->open('InvoiceDetailSummary')
            ->open('SubtotalAmount')->money($invoice->subtotal, $currency)->close()
            ->open('Tax')
            ->money(0, $currency)
            ->element('Description', 'No tax', ['xml:lang' => 'en-US'])
            ->close()
            ->open('NetAmount')->money($invoice->total, $currency)->close()
            ->close()
            ->close()
            ->close();

        return $writer->toXml();
    }
}
