<?php

namespace App\Models;

use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'code', 'symbol', 'precision', 'cxml_uom'])]
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    protected $attributes = [
        'precision' => 0,
    ];

    /**
     * Resolve the cXML UnitOfMeasure code, falling back to the configured
     * mapping for this unit code (and finally to "EA").
     */
    public function cxmlUom(): string
    {
        if (filled($this->cxml_uom)) {
            return (string) $this->cxml_uom;
        }

        $mapping = (array) config('coupa.uom', []);

        return (string) ($mapping[strtoupper((string) $this->code)] ?? 'EA');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precision' => 'integer',
        ];
    }
}
