<?php

namespace App\Support\Cxml;

use App\Models\PunchoutConnection;

final class PunchOutSetupResponseBuilder
{
    public static function build(PunchoutConnection $connection, string $startPageUrl): string
    {
        $writer = CxmlEnvelope::response((string) config('coupa.dtd.punchout_setup'));

        $writer->open('Response')
            ->element('Status', 'OK', ['code' => '200', 'text' => 'OK'])
            ->open('PunchOutSetupResponse')
            ->open('StartPage')
            ->element('URL', $startPageUrl)
            ->close()
            ->close()
            ->close();

        return $writer->toXml();
    }
}
