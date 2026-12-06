<?php

namespace App\Support\Cxml;

use App\Models\PunchoutConnection;

/**
 * Builds the cXML Header envelope.
 *
 * Outbound requests (order messages, confirmations, ASNs, and invoices) go
 * from the supplier (Kärcher) to the buyer (Coupa), and are authenticated
 * with the supplier credential + shared secret.
 *
 * cXML responses (PunchOutSetupResponse, OrderRequest responses, and error
 * responses) must not carry a Header: the DTD models cXML as either
 * (Header, (Message | Request)) or Response.
 */
final class CxmlEnvelope
{
    public static function outbound(PunchoutConnection $connection, string $version, ?string $payloadId = null): XmlWriter
    {
        $writer = XmlWriter::cxml($version, $payloadId);

        $writer->open('Header')
            ->open('From')
            ->open('Credential', ['domain' => $connection->supplier_domain])
            ->element('Identity', $connection->supplier_identity)
            ->close()
            ->close()
            ->open('To')
            ->open('Credential', ['domain' => $connection->buyer_domain])
            ->element('Identity', $connection->buyer_identity)
            ->close()
            ->close()
            ->open('Sender')
            ->open('Credential', ['domain' => $connection->supplier_domain])
            ->element('Identity', $connection->supplier_identity)
            ->element('SharedSecret', $connection->shared_secret)
            ->close()
            ->element('UserAgent', 'Karcher PunchOut 1.0')
            ->close()
            ->close();

        return $writer;
    }

    public static function response(string $version, ?string $payloadId = null): XmlWriter
    {
        return XmlWriter::cxml($version, $payloadId);
    }
}
