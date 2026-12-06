<?php

namespace App\Filament\Products\Resources\Products\Schemas;

use App\Enums\ProductStatus;
use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identification')
                    ->columns(1)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                                if ((string) $get('slug') !== Str::slug($old ?? '')) {
                                    return;
                                }

                                $set('slug', Str::slug($state ?? ''));
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('sku')
                            ->label('SKU')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Generated automatically when the product is created. SKU cannot be changed.')
                            ->visibleOn('edit'),
                        TextInput::make('customer_sku')
                            ->label('Customer SKU')
                            ->maxLength(100),
                    ]),
                Section::make('Classification')
                    ->columns(1)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required(),
                                TextInput::make('slug')
                                    ->required()
                                    ->unique(),
                            ]),
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('unit_id')
                            ->label('Unit of measure')
                            ->relationship('unit', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ]),
                Section::make('Pricing & Stock')
                    ->columns(1)
                    ->schema([
                        TextInput::make('price')
                            ->label('Cost price (COGS)')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->prefix('Rp')
                            ->helperText('Unit cost used for inventory valuation and COGS.'),
                        TextInput::make('selling_price')
                            ->label('Selling price')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->prefix('Rp')
                            ->helperText('Price shown to customers on the catalog and storefront.'),
                        TextInput::make('list_price')
                            ->label('List price')
                            ->numeric()
                            ->default(null)
                            ->minValue(0)
                            ->prefix('Rp')
                            ->helperText('Original selling price before discount.'),
                        TextInput::make('quantity_on_hand')
                            ->label('Quantity on hand')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->helperText('Single stock figure for this SKU.'),
                        Select::make('status')
                            ->options(ProductStatus::class)
                            ->required(),
                        Toggle::make('is_featured')
                            ->default(false),
                        Toggle::make('is_sellable')
                            ->label('Sellable')
                            ->default(true)
                            ->helperText('Show this SKU on the storefront catalog.'),
                    ]),
                Section::make('Sales attributes')
                    ->columns(1)
                    ->description('Optional attributes for this SKU, used on the storefront.')
                    ->schema([
                        TextInput::make('model_number')
                            ->maxLength(255),
                        TextInput::make('size')
                            ->maxLength(50),
                        TextInput::make('color')
                            ->maxLength(50),
                        FileUpload::make('image_path')
                            ->label('Product image')
                            ->disk('public')
                            ->image()
                            ->imageEditor()
                            ->directory('products')
                            ->openable(),
                        TextInput::make('leadtime')
                            ->label('Lead time (days)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(365)
                            ->suffix('days'),
                        TextInput::make('supply_city')
                            ->label('Supply city')
                            ->maxLength(255),
                    ]),
                Section::make('Description')
                    ->schema([
                        Textarea::make('description')
                            ->rows(5),
                    ]),
                Section::make('Images')
                    ->schema([
                        Repeater::make('images')
                            ->relationship()
                            ->label('Product images')
                            ->schema([
                                FileUpload::make('image_path')
                                    ->disk('public')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('products')
                                    ->openable()
                                    ->required(),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->columns(1),
                    ]),
                Section::make('Additional attributes')
                    ->schema([
                        KeyValue::make('metadata')
                            ->keyLabel('Attribute')
                            ->valueLabel('Value')
                            ->addActionLabel('Add attribute'),
                    ]),
            ]);
    }

    /**
     * Values carried over when copying a product into a new one: the
     * identification, classification, description, sales attributes (except
     * the image) and additional attributes. The SKU, prices, stock level,
     * status and images stay blank so the copy starts as its own SKU.
     *
     * @return array<string, mixed>
     */
    public static function copyPayload(Product $product): array
    {
        return [
            'name' => $product->name,
            'slug' => self::uniqueSlug($product->slug),
            'customer_sku' => $product->customer_sku,
            'brand_id' => $product->brand_id,
            'category_id' => $product->category_id,
            'unit_id' => $product->unit_id,
            'description' => $product->description,
            'model_number' => $product->model_number,
            'size' => $product->size,
            'color' => $product->color,
            'leadtime' => $product->leadtime,
            'supply_city' => $product->supply_city,
            'metadata' => $product->metadata ?? [],
        ];
    }

    /**
     * "drill-18v" becomes "drill-18v-copy", then "drill-18v-copy-2" and so
     * on. Soft-deleted rows still hold the unique index, so they count too.
     */
    public static function uniqueSlug(?string $slug): string
    {
        $base = (string) preg_replace('/-copy(-\d+)?$/', '', Str::slug((string) $slug));

        if ($base === '') {
            $base = 'product';
        }

        $candidate = $base.'-copy';
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-copy-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
