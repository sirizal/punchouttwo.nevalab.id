<?php

namespace App\Support\Cxml;

final class ErrorResponseBuilder
{
    /**
     * Build a header-less cXML Response used when the request cannot be
     * authenticated (unknown connection, bad secret, invalid payload).
     */
    public static function build(int $code, string $text): string
    {
        $writer = CxmlEnvelope::response((string) config('coupa.dtd.punchout_setup'));

        $writer->open('Response')
            ->element('Status', $text, ['code' => (string) $code, 'text' => $text])
            ->close();

        return $writer->toXml();
    }
}
