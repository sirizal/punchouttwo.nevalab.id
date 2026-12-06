<?php

namespace App\Support\Cxml;

use App\Enums\PunchOutOperation;
use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

/**
 * Parsed PunchOutSetupRequest.
 */
final class PunchOutSetupRequest
{
    /**
     * @param  array<string, string>  $extrinsics
     * @param  array<int, PunchOutItem>  $items
     * @param  array<string, mixed>  $shipTo
     */
    public function __construct(
        public readonly string $payloadId,
        public readonly string $timestamp,
        public readonly string $deploymentMode,
        public readonly PunchOutOperation $operation,
        public readonly string $buyerCookie,
        public readonly ?string $browserFormPost,
        public readonly ?string $userEmail,
        public readonly ?string $userName,
        public readonly ?string $businessUnit,
        public readonly ?string $selectedSku,
        public readonly array $extrinsics,
        public readonly array $items,
        public readonly array $shipTo,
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

        if ($payloadId === '') {
            throw new InvalidArgumentException('payloadID wajib diisi.');
        }

        if ($timestamp === '') {
            throw new InvalidArgumentException('timestamp wajib diisi.');
        }

        $request = CxmlParser::nodes($document, '/cXML/Request')[0] ?? null;

        if (! $request instanceof DOMElement) {
            throw new InvalidArgumentException('Request tidak ditemukan.');
        }

        $setup = CxmlParser::nodes($document, '/cXML/Request/PunchOutSetupRequest')[0] ?? null;

        if (! $setup instanceof DOMElement) {
            throw new InvalidArgumentException('PunchOutSetupRequest tidak ditemukan.');
        }

        $operation = PunchOutOperation::tryFrom(mb_strtolower($setup->getAttribute('operation')));

        if ($operation === null) {
            throw new InvalidArgumentException('operation PunchOut tidak valid.');
        }

        $buyerCookieNode = CxmlParser::nodes($document, 'BuyerCookie', $setup)[0] ?? null;

        if (! $buyerCookieNode instanceof DOMNode) {
            throw new InvalidArgumentException('BuyerCookie wajib diisi.');
        }

        $extrinsics = [];

        foreach (CxmlParser::nodes($document, 'Extrinsic', $setup) as $extrinsic) {
            if (! $extrinsic instanceof DOMElement) {
                continue;
            }

            $name = trim($extrinsic->getAttribute('name'));

            if ($name === '') {
                continue;
            }

            $extrinsics[$name] = trim((string) $extrinsic->nodeValue);
        }

        $contact = CxmlParser::nodes($document, "Contact[@role='endUser']", $setup)[0] ?? null;

        $items = [];

        foreach (CxmlParser::nodes($document, 'ItemOut', $setup) as $itemOut) {
            if (! $itemOut instanceof DOMElement) {
                continue;
            }

            $items[] = PunchOutItem::fromItemOut($document, $itemOut);
        }

        return new self(
            payloadId: $payloadId,
            timestamp: $timestamp,
            deploymentMode: $request->getAttribute('deploymentMode') ?: 'production',
            operation: $operation,
            buyerCookie: CxmlParser::string($document, 'BuyerCookie', $setup) ?? '',
            browserFormPost: CxmlParser::string($document, 'BrowserFormPost/URL', $setup),
            userEmail: ($contact instanceof DOMNode ? CxmlParser::string($document, 'Email', $contact) : null)
                ?? ($extrinsics['UserEmail'] ?? null),
            userName: ($contact instanceof DOMNode ? CxmlParser::string($document, 'Name', $contact) : null)
                ?? ($extrinsics['User'] ?? $extrinsics['UserName'] ?? null),
            businessUnit: $extrinsics['BusinessUnit'] ?? $extrinsics['BusinessUnitName'] ?? null,
            selectedSku: CxmlParser::string($document, 'SelectedItem/ItemID/SupplierPartID', $setup),
            extrinsics: $extrinsics,
            items: $items,
            shipTo: CxmlParser::address($document, 'ShipTo', $setup),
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
