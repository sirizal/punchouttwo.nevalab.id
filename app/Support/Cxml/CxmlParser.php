<?php

namespace App\Support\Cxml;

use DOMDocument;
use DOMNode;
use DOMXPath;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Safe cXML parsing helpers.
 *
 * Network access and external entity expansion are disabled, so a hostile
 * payload cannot read local files or reach internal hosts.
 */
final class CxmlParser
{
    public static function fromRequest(Request $request): DOMDocument
    {
        return self::parse(self::payload($request));
    }

    /**
     * Extract the cXML document from a raw XML body, a form-encoded
     * "cXML-urlencoded" field, or a "cXML-base64" field.
     */
    public static function payload(Request $request): string
    {
        $urlencoded = $request->input('cXML-urlencoded');

        if (is_string($urlencoded) && trim($urlencoded) !== '') {
            return $urlencoded;
        }

        $base64 = $request->input('cXML-base64');

        if (is_string($base64) && trim($base64) !== '') {
            $decoded = base64_decode($base64, true);

            if ($decoded === false) {
                throw new InvalidArgumentException('Payload cXML-base64 tidak valid.');
            }

            return $decoded;
        }

        return (string) $request->getContent();
    }

    public static function parse(string $xml): DOMDocument
    {
        if (trim($xml) === '') {
            throw new InvalidArgumentException('Payload cXML kosong.');
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_NOBLANKS);

        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            $message = isset($errors[0]) ? trim($errors[0]->message) : 'XML tidak valid.';

            throw new InvalidArgumentException('Payload cXML tidak valid: '.$message);
        }

        if ($document->documentElement?->nodeName !== 'cXML') {
            throw new InvalidArgumentException('Root element cXML tidak ditemukan.');
        }

        return $document;
    }

    public static function xpath(DOMDocument $document): DOMXPath
    {
        return new DOMXPath($document);
    }

    /**
     * @return array<int, DOMNode>
     */
    public static function nodes(DOMDocument $document, string $expression, ?DOMNode $context = null): array
    {
        $nodes = self::xpath($document)->query($expression, $context);

        if ($nodes === false) {
            return [];
        }

        $result = [];

        foreach ($nodes as $node) {
            $result[] = $node;
        }

        return $result;
    }

    public static function string(DOMDocument $document, string $expression, ?DOMNode $context = null): ?string
    {
        $nodes = self::xpath($document)->query($expression, $context);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $value = trim((string) ($nodes->item(0)?->nodeValue ?? ''));

        return $value === '' ? null : $value;
    }

    public static function attribute(DOMDocument $document, string $expression, string $attribute, ?DOMNode $context = null): ?string
    {
        $nodes = self::xpath($document)->query($expression, $context);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);

        if (! $node instanceof DOMNode) {
            return null;
        }

        $value = trim((string) $node->attributes?->getNamedItem($attribute)?->nodeValue);

        return $value === '' ? null : $value;
    }

    /**
     * Return the raw, serialized child nodes of an element. Used for the
     * BuyerCookie, whose content is opaque XML.
     */
    public static function innerXml(DOMDocument $document, DOMNode $node): string
    {
        $xml = '';

        foreach ($node->childNodes as $child) {
            $xml .= (string) $document->saveXML($child);
        }

        return $xml;
    }

    /**
     * Normalize a ShipTo/BillTo address block.
     *
     * @return array<string, mixed>
     */
    public static function address(DOMDocument $document, string $element, DOMNode $context): array
    {
        $node = self::nodes($document, $element, $context)[0] ?? null;

        if (! $node instanceof DOMNode) {
            return [];
        }

        return [
            'address_id' => $node instanceof DOMElement ? $node->getAttribute('addressID') : null,
            'name' => self::string($document, 'PostalAddress/Name', $node),
            'deliver_to' => self::string($document, 'PostalAddress/DeliverTo', $node),
            'street' => self::string($document, 'PostalAddress/Street', $node),
            'city' => self::string($document, 'PostalAddress/City', $node),
            'state' => self::string($document, 'PostalAddress/State', $node),
            'postal_code' => self::string($document, 'PostalAddress/PostalCode', $node),
            'country' => self::string($document, 'PostalAddress/Country', $node),
        ];
    }
}
