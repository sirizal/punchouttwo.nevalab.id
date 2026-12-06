<?php

namespace App\Filament\Products\Resources\Units\Pages;

use App\Filament\Products\Pages\ImportCatalog;
use App\Filament\Products\Resources\Units\UnitResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListUnits extends ListRecords
{
    protected static string $resource = UnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(fn (): string => ImportCatalog::getUrl(['type' => 'unit'])),
        ];
    }
}
