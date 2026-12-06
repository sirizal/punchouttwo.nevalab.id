<?php

namespace App\Filament\Products\Pages;

use App\Models\Unit;
use App\Services\Products\ProductLinkImportService;
use App\Services\Products\ProductLinkPreviewService;
use App\Support\CategoryHierarchy;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

class ImportFromLink extends Page
{
    protected static UnitEnum|string|null $navigationGroup = 'Products';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Import from Link';

    protected static ?string $navigationLabel = 'Import from Link';

    protected string $view = 'filament.pages.products.import-from-link';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $previewData = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(2)
            ->schema([
                TextInput::make('url')
                    ->label('Product link')
                    ->url()
                    ->required()
                    ->placeholder('https://www.kaercher.com/id/professional/.../product.html')
                    ->helperText('Paste a Kärcher product page link to preview its catalog data.')
                    ->columnSpanFull(),
                Select::make('category_id')
                    ->label('Category')
                    ->options(fn (): array => CategoryHierarchy::options(leavesOnly: true))
                    ->searchable()
                    ->required()
                    ->placeholder('Select a category')
                    ->helperText('Only leaf categories are listed, labeled with their full hierarchy.')
                    ->columnSpanFull(),
                Select::make('unit_id')
                    ->label('Unit')
                    ->options(fn (): array => Unit::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required()
                    ->placeholder('Select a unit'),
                TextInput::make('selling_price')
                    ->label('Selling price')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp'),
            ]);
    }

    public function preview(): void
    {
        $this->form->validate();

        $state = $this->form->getState();

        try {
            $preview = app(ProductLinkPreviewService::class)->preview($state['url']);
        } catch (Throwable $e) {
            $this->previewData = null;

            Notification::make()
                ->title('Could not preview the product link')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        $unit = filled($state['unit_id'] ?? null)
            ? Unit::query()->find($state['unit_id'])
            : null;

        $preview['category'] = CategoryHierarchy::label((int) $state['category_id']);
        $preview['brand'] = app(ProductLinkImportService::class)->resolveBrand()?->name;
        $preview['unit'] = $unit ? ($unit->symbol ?: $unit->name) : null;
        $preview['selling_price'] = filled($state['selling_price'] ?? null)
            ? (float) $state['selling_price']
            : null;
        $preview['url'] = $state['url'];

        $this->previewData = $preview;

        Notification::make()
            ->title('Preview ready')
            ->body('Nothing has been saved yet.')
            ->success()
            ->send();
    }

    public function clearPreview(): void
    {
        $this->previewData = null;
    }

    public function import(): void
    {
        $this->form->validate();

        $state = $this->form->getState();

        if ($this->previewData === null || ($this->previewData['url'] ?? null) !== $state['url']) {
            Notification::make()
                ->title('Preview the product link first')
                ->body('The preview must match the current link before it can be imported.')
                ->warning()
                ->send();

            return;
        }

        try {
            $product = app(ProductLinkImportService::class)->import(
                $this->previewData,
                categoryId: (int) $state['category_id'],
                unitId: (int) $state['unit_id'],
                sellingPrice: filled($state['selling_price'] ?? null) ? (float) $state['selling_price'] : 0.0,
            );
        } catch (Throwable $e) {
            Notification::make()
                ->title('Could not import the product')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->previewData = null;
        $this->form->fill();

        Notification::make()
            ->title('Product imported')
            ->body("{$product->name} ({$product->sku}) was added to the catalog.")
            ->success()
            ->send();
    }
}
