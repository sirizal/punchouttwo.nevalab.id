<?php

namespace App\Filament\Products\Resources\Brands\Pages;

use App\Filament\Products\Pages\ImportCatalog;
use App\Filament\Products\Resources\Brands\BrandResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListBrands extends ListRecords
{
    protected static string $resource = BrandResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(fn (): string => ImportCatalog::getUrl(['type' => 'brand'])),
        ];
    }
}
