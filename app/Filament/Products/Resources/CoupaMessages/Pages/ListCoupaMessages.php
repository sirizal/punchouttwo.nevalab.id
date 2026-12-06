<?php

namespace App\Filament\Products\Resources\CoupaMessages\Pages;

use App\Filament\Products\Resources\CoupaMessages\CoupaMessageResource;
use Filament\Resources\Pages\ListRecords;

class ListCoupaMessages extends ListRecords
{
    protected static string $resource = CoupaMessageResource::class;

    public function getSubheading(): ?string
    {
        return 'Log semua dokumen cXML yang masuk dan keluar.';
    }
}
