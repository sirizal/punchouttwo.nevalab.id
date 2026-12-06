<?php

namespace App\Support\Cxml;

use App\Models\Product;

/**
 * A single PunchOut line item, independent from the Eloquent cart so that
 * "inspect" sessions can echo back the exact lines Coupa sent.
 */
final class PunchOutItem
{
    public function __construct(
        public readonly string $supplierPartId,
        public readonly string $supplierPartAuxiliaryId,
        public readonly string $description,
        public readonly float $unitPrice,
        public readonly string $uom,
        public readonly ?string $unspsc,
        public readonly ?string $manufacturerPartId,
        public readonly ?string $manufacturerName,
        public readonly int $leadTime,
        public readonly float $quantity,
    ) {}

    public static function fromProduct(Product $product, float $quantity): self
    {
        return new self(
            supplierPartId: (string) $product->sku,
            supplierPartAuxiliaryId: 'product:'.$product->id,
            description: (string) $product->name,
            unitPrice: (float) $product->selling_price,
            uom: $product->unit?->cxmlUom() ?? 'EA',
            unspsc: $product->unspsc(),
            manufacturerPartId: $product->model_number,
            manufacturerName: $product->brand?->name,
            leadTime: (int) ($product->leadtime ?? 0),
            quantity: $quantity,
        );
    }

    /**
     * Build an item from an ItemOut element (used by inspect/edit sessions).
     */
    public static function fromItemOut(\DOMDocument $document, \DOMElement $itemOut): self
    {
        $supplierPartId = CxmlParser::string($document, 'ItemID/SupplierPartID', $itemOut)
            ?? CxmlParser::string($document, 'ItemDetail/ManufacturerPartID', $itemOut)
            ?? '';

        return new self(
            supplierPartId: $supplierPartId,
            supplierPartAuxiliaryId: CxmlParser::string($document, 'ItemID/SupplierPartAuxiliaryID', $itemOut) ?? '',
            description: CxmlParser::string($document, 'ItemDetail/Description', $itemOut) ?? $supplierPartId,
            unitPrice: (float) (CxmlParser::string($document, 'ItemDetail/UnitPrice/Money', $itemOut) ?? 0),
            uom: CxmlParser::string($document, 'ItemDetail/UnitOfMeasure', $itemOut)
                ?? CxmlParser::string($document, 'UnitOfMeasure', $itemOut)
                ?? 'EA',
            unspsc: CxmlParser::string($document, 'ItemDetail/Classification', $itemOut),
            manufacturerPartId: CxmlParser::string($document, 'ItemDetail/ManufacturerPartID', $itemOut),
            manufacturerName: CxmlParser::string($document, 'ItemDetail/ManufacturerName', $itemOut),
            leadTime: (int) (CxmlParser::string($document, 'ItemDetail/LeadTime', $itemOut) ?? 0),
            quantity: (float) ($itemOut->getAttribute('quantity') ?: 0),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'supplier_part_id' => $this->supplierPartId,
            'supplier_part_auxiliary_id' => $this->supplierPartAuxiliaryId,
            'description' => $this->description,
            'unit_price' => $this->unitPrice,
            'uom' => $this->uom,
            'unspsc' => $this->unspsc,
            'manufacturer_part_id' => $this->manufacturerPartId,
            'manufacturer_name' => $this->manufacturerName,
            'lead_time' => $this->leadTime,
            'quantity' => $this->quantity,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            supplierPartId: (string) ($data['supplier_part_id'] ?? ''),
            supplierPartAuxiliaryId: (string) ($data['supplier_part_auxiliary_id'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            unitPrice: (float) ($data['unit_price'] ?? 0),
            uom: (string) ($data['uom'] ?? 'EA'),
            unspsc: isset($data['unspsc']) ? (string) $data['unspsc'] : null,
            manufacturerPartId: isset($data['manufacturer_part_id']) ? (string) $data['manufacturer_part_id'] : null,
            manufacturerName: isset($data['manufacturer_name']) ? (string) $data['manufacturer_name'] : null,
            leadTime: (int) ($data['lead_time'] ?? 0),
            quantity: (float) ($data['quantity'] ?? 0),
        );
    }

    public function lineTotal(): float
    {
        return round($this->quantity * $this->unitPrice, 2);
    }
}
