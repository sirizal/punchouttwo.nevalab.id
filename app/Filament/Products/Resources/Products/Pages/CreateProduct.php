<?php

namespace App\Filament\Products\Resources\Products\Pages;

use App\Filament\Products\Resources\Products\ProductResource;
use App\Filament\Products\Resources\Products\Schemas\ProductForm;
use App\Models\Product;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * The product this form was opened from via "Copy" (?copy={id}).
     */
    protected ?Product $copySource = null;

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $this->form->fill();

        if ($source = $this->copySource()) {
            // Layer the copied values over the form defaults so the fields we
            // do not copy still start from their usual values.
            $this->form->fill(array_replace(
                (array) $this->form->getRawState(),
                ProductForm::copyPayload($source),
            ));

            Notification::make()
                ->title('Copied from '.$source->name)
                ->body('The SKU, prices, stock and images were left blank.')
                ->info()
                ->send();
        }

        $this->callHook('afterFill');
    }

    protected function copySource(): ?Product
    {
        $id = (int) request()->query('copy', 0);

        if ($id <= 0) {
            return null;
        }

        $this->copySource ??= Product::withTrashed()->find($id);

        return $this->copySource;
    }
}
