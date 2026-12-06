<?php

namespace App\Filament\Products\Resources\CoupaOrders\Pages;

use App\Filament\Products\Resources\CoupaOrders\CoupaOrderResource;
use App\Models\CoupaOrder;
use Filament\Resources\Pages\ListRecords;

class ListCoupaOrders extends ListRecords
{
    protected static string $resource = CoupaOrderResource::class;

    public function getSubheading(): ?string
    {
        $count = CoupaOrder::query()->count();

        return $count === 0
            ? 'Belum ada purchase order yang diterima dari Coupa.'
            : "{$count} purchase order diterima dari Coupa.";
    }
}
