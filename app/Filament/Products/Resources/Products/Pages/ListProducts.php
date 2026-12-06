<?php

namespace App\Filament\Products\Resources\Products\Pages;

use App\Filament\Products\Pages\ImportCatalog;
use App\Filament\Products\Pages\ImportFromLink;
use App\Filament\Products\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(fn (): string => ImportCatalog::getUrl(['type' => 'product'])),
            Action::make('importFromLink')
                ->label('Import from Link')
                ->icon(Heroicon::OutlinedLink)
                ->color('gray')
                ->url(fn (): string => ImportFromLink::getUrl()),
        ];
    }
}
