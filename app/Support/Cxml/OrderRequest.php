<?php

namespace App\Support\Cxml;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

/**
 * Parsed cXML OrderRequest (purchase order).
 */
final class OrderRequest
{
    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $shipTo
     * @param  array<string, mixed>  $billTo
     */
    public function __construct(
        public readonly string $payloadId,
        public readonly string $timestamp,
        public readonly string $deploymentMode,
        public readonly string $orderId,
        public readonly ?string $requisitionId,
        public readonly ?CarbonInterface $orderDate,
        public readonly string $type,
        public readonly string $currency,
        public readonly float $total,
        public readonly array $shipTo,
        public readonly array $billTo,
        public readonly array $lines,
        public readonly Credential $from,
        public readonly Credential $to,
        public readonly Credential $sender,
        public readonly ?string $sharedSecret,
    ) {}

    public static function fromDocument(DOMDocument $document): self
    {
        $root = $document->documentElement;
        $payloadId = trim((string) $root?->getAttribute('payloadID'));
        $timestamp = trim((string) $root?->getAttribute('timestamp'));

        if ($payloadId === '' || $timestamp === '') {
            throw new InvalidArgumentException('payloadID dan timestamp wajib diisi.');
        }

        $request = CxmlParser::nodes($document, '/cXML/Request')[0] ?? null;
        $orderRequest = CxmlParser::nodes($document, '/cXML/Request/OrderRequest')[0] ?? null;

        if (! $request instanceof DOMElement || ! $orderRequest instanceof DOMElement) {
            throw new InvalidArgumentException('OrderRequest tidak ditemukan.');
        }

        $header = CxmlParser::nodes($document, 'OrderRequestHeader', $orderRequest)[0] ?? null;

        if (! $header instanceof DOMElement) {
            throw new InvalidArgumentException('OrderRequestHeader tidak ditemukan.');
        }

        $orderId = trim($header->getAttribute('orderID'));

        if ($orderId === '') {
            throw new InvalidArgumentException('orderID wajib diisi.');
        }

        $orderDate = null;

        try {
            $orderDate = $header->getAttribute('orderDate') !== ''
                ? Carbon::parse($header->getAttribute('orderDate'))
                : null;
        } catch (\Throwable) {
            $orderDate = null;
        }

        $lines = [];

        foreach (CxmlParser::nodes($document, 'ItemOut', $orderRequest) as $itemOut) {
            if (! $itemOut instanceof DOMElement) {
                continue;
            }

            $lines[] = [
                'line_number' => (int) ($itemOut->getAttribute('lineNumber') ?: 0),
                'quantity' => (float) ($itemOut->getAttribute('quantity') ?: 0),
                'sku' => CxmlParser::string($document, 'ItemID/SupplierPartID', $itemOut),
                'description' => CxmlParser::string($document, 'ItemDetail/Description', $itemOut),
                'uom' => CxmlParser::string($document, 'ItemDetail/UnitOfMeasure', $itemOut)
                    ?? CxmlParser::string($document, 'UnitOfMeasure', $itemOut),
                'unit_price' => (float) (CxmlParser::string($document, 'ItemDetail/UnitPrice/Money', $itemOut) ?? 0),
                'unspsc' => CxmlParser::string($document, 'ItemDetail/Classification', $itemOut),
            ];
        }

        $firstLine = $lines[0] ?? null;
        $firstItemOut = CxmlParser::nodes($document, 'ItemOut', $orderRequest)[0] ?? null;

        $currency = ($firstItemOut instanceof DOMNode
            ? CxmlParser::attribute($document, 'ItemDetail/UnitPrice/Money', 'currency', $firstItemOut)
            : null)
            ?? CxmlParser::attribute($document, 'OrderRequestHeader/Total/Money', 'currency', $orderRequest)
            ?? (string) config('coupa.currency', 'IDR');

        return new self(
            payloadId: $payloadId,
            timestamp: $timestamp,
            deploymentMode: $request->getAttribute('deploymentMode') ?: 'production',
            orderId: $orderId,
            requisitionId: $header->getAttribute('requisitionID') ?: null,
            orderDate: $orderDate,
            type: $header->getAttribute('type') ?: 'new',
            currency: $currency,
            total: (float) (CxmlParser::string($document, 'OrderRequestHeader/Total/Money', $orderRequest) ?? 0),
            shipTo: CxmlParser::address($document, 'OrderRequestHeader/ShipTo', $orderRequest),
            billTo: CxmlParser::address($document, 'OrderRequestHeader/BillTo', $orderRequest),
            lines: $lines,
            from: self::credential($document, '/cXML/Header/From/Credential'),
            to: self::credential($document, '/cXML/Header/To/Credential'),
            sender: self::credential($document, '/cXML/Header/Sender/Credential'),
            sharedSecret: CxmlParser::string($document, '/cXML/Header/Sender/Credential/SharedSecret'),
        );
    }

    private static function credential(DOMDocument $document, string $expression): Credential
    {
        $node = CxmlParser::nodes($document, $expression)[0] ?? null;

        if (! $node instanceof DOMElement) {
            throw new InvalidArgumentException('Kredensial cXML tidak lengkap.');
        }

        $identity = CxmlParser::string($document, 'Identity', $node);

        if ($identity === null) {
            throw new InvalidArgumentException('Identity cXML tidak lengkap.');
        }

        return new Credential(
            domain: trim($node->getAttribute('domain')),
            identity: $identity,
        );
    }
}
