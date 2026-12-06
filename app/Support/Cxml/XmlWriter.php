<?php

namespace App\Support\Cxml;

use DOMDocument;
use DOMElement;
use DOMImplementation;
use Illuminate\Support\Str;

/**
 * Minimal fluent cXML writer.
 *
 * The writer keeps a cursor over the element currently being written. Use
 * open() to append a child and descend into it, close() to ascend, and
 * element()/money() to append leaf nodes.
 */
final class XmlWriter
{
    private DOMDocument $document;

    private DOMElement $current;

    /**
     * @var array<int, DOMElement>
     */
    private array $stack = [];

    private function __construct(
        string $version,
        string $payloadId,
        string $timestamp,
        string $language,
        ?string $doctypeUrl,
    ) {
        $this->document = new DOMDocument('1.0', 'UTF-8');
        $this->document->formatOutput = true;

        if ($doctypeUrl !== null) {
            $this->document->appendChild(
                (new DOMImplementation)->createDocumentType('cXML', '', $doctypeUrl)
            );
        }

        $root = $this->document->createElement('cXML');
        $root->setAttribute('version', $version);
        $root->setAttribute('payloadID', $payloadId);
        $root->setAttribute('timestamp', $timestamp);
        $root->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', $language);
        $this->document->appendChild($root);

        $this->current = $root;
    }

    public static function cxml(
        string $version,
        ?string $payloadId = null,
        ?string $timestamp = null,
        string $language = 'en-US',
        bool $withDoctype = true,
    ): self {
        return new self(
            $version,
            $payloadId ?? (string) Str::uuid(),
            $timestamp ?? now()->toIso8601String(),
            $language,
            $withDoctype ? 'http://xml.cxml.org/schemas/cXML/'.$version.'/cXML.dtd' : null,
        );
    }

    /**
     * @param  array<string, string|int|float|null>  $attributes
     */
    public function open(string $name, array $attributes = []): self
    {
        $element = $this->document->createElement($name);
        $this->applyAttributes($element, $attributes);
        $this->current->appendChild($element);

        $this->stack[] = $this->current;
        $this->current = $element;

        return $this;
    }

    public function close(): self
    {
        $previous = array_pop($this->stack);

        if ($previous !== null) {
            $this->current = $previous;
        }

        return $this;
    }

    /**
     * @param  array<string, string|int|float|null>  $attributes
     */
    public function element(string $name, ?string $text = null, array $attributes = []): self
    {
        $element = $this->document->createElement($name);
        $this->applyAttributes($element, $attributes);

        if ($text !== null) {
            $element->appendChild($this->document->createTextNode($text));
        }

        $this->current->appendChild($element);

        return $this;
    }

    /**
     * Append a raw XML fragment (for example a BuyerCookie).
     */
    public function raw(string $xml): self
    {
        if (trim($xml) === '') {
            return $this;
        }

        $fragment = $this->document->createDocumentFragment();

        if ($fragment->appendXML($xml)) {
            $this->current->appendChild($fragment);
        }

        return $this;
    }

    /**
     * Append a <Money currency="..."> element to the current node.
     */
    public function money(string|float|int $amount, ?string $currency = null): self
    {
        return $this->element(
            'Money',
            number_format((float) $amount, 2, '.', ''),
            ['currency' => $currency ?? (string) config('coupa.currency', 'IDR')],
        );
    }

    public function toXml(): string
    {
        return (string) $this->document->saveXML();
    }

    public function document(): DOMDocument
    {
        return $this->document;
    }

    /**
     * @param  array<string, string|int|float|null>  $attributes
     */
    private function applyAttributes(DOMElement $element, array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            if ($value === null) {
                continue;
            }

            if (str_starts_with($name, 'xml:')) {
                $element->setAttributeNS('http://www.w3.org/XML/1998/namespace', $name, (string) $value);

                continue;
            }

            $element->setAttribute($name, (string) $value);
        }
    }
}
