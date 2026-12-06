<?php

namespace App\Filament\Products\Resources\CoupaOrders;

use App\Filament\Products\Resources\CoupaOrders\Pages\ListCoupaOrders;
use App\Filament\Products\Resources\CoupaOrders\Pages\ViewCoupaOrder;
use App\Filament\Products\Resources\CoupaOrders\RelationManagers\LinesRelationManager;
use App\Filament\Products\Resources\CoupaOrders\Schemas\CoupaOrderInfolist;
use App\Filament\Products\Resources\CoupaOrders\Tables\CoupaOrdersTable;
use App\Models\CoupaOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Read-only view of purchase orders received from Coupa.
 */
class CoupaOrderResource extends Resource
{
    protected static ?string $model = CoupaOrder::class;

    protected static UnitEnum|string|null $navigationGroup = 'Coupa';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $recordTitleAttribute = 'order_id';

    protected static ?string $modelLabel = 'Coupa order';

    protected static ?string $pluralModelLabel = 'Coupa orders';

    public static function infolist(Schema $schema): Schema
    {
        return CoupaOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoupaOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupaOrders::route('/'),
            'view' => ViewCoupaOrder::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(mixed $record): bool
    {
        return false;
    }
}
