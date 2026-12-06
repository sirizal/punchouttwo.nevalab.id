<?php

namespace App\Filament\Products\Resources\Products\Pages;

use App\Filament\Products\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('copy')
                ->label('Copy')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->tooltip('Create a new product from this one')
                ->visible(fn (): bool => ProductResource::canCreate())
                ->url(fn (Product $record): string => ProductResource::getUrl('create', ['copy' => $record->getKey()])),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
