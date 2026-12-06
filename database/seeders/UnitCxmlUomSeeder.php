<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitCxmlUomSeeder extends Seeder
{
    /**
     * Map the storefront unit codes to their cXML UnitOfMeasure codes.
     *
     * Idempotent: only updates units that exist and only when the code is
     * present in config('coupa.uom').
     */
    public function run(): void
    {
        foreach ((array) config('coupa.uom', []) as $unitCode => $cxmlUom) {
            Unit::query()
                ->where('code', strtoupper((string) $unitCode))
                ->update(['cxml_uom' => $cxmlUom]);
        }
    }
}
