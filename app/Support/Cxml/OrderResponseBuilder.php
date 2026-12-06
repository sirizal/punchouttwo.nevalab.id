<?php

namespace App\Support\Cxml;

use App\Models\PunchoutConnection;

final class OrderResponseBuilder
{
    /**
     * Build the generic cXML Response Coupa expects after an OrderRequest.
     *
     * cXML has no dedicated OrderResponse element; a 200 OK status is the
     * acknowledgement that the purchase order was accepted.
     */
    public static function build(PunchoutConnection $connection, string $text = 'OK', int $code = 200): string
    {
        $writer = CxmlEnvelope::response((string) config('coupa.dtd.order_response'));

        $writer->open('Response')
            ->element('Status', $text, ['code' => (string) $code, 'text' => $text])
            ->close();

        return $writer->toXml();
    }
}
