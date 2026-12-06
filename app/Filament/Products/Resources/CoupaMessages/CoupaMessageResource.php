<?php

namespace App\Filament\Products\Resources\CoupaMessages;

use App\Filament\Products\Resources\CoupaMessages\Pages\ListCoupaMessages;
use App\Filament\Products\Resources\CoupaMessages\Pages\ViewCoupaMessage;
use App\Filament\Products\Resources\CoupaMessages\Schemas\CoupaMessageInfolist;
use App\Filament\Products\Resources\CoupaMessages\Tables\CoupaMessagesTable;
use App\Models\CoupaMessage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Read-only audit log of every cXML document exchanged with Coupa.
 */
class CoupaMessageResource extends Resource
{
    protected static ?string $model = CoupaMessage::class;

    protected static UnitEnum|string|null $navigationGroup = 'Coupa';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $modelLabel = 'Coupa message';

    protected static ?string $pluralModelLabel = 'Coupa messages';

    public static function infolist(Schema $schema): Schema
    {
        return CoupaMessageInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoupaMessagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupaMessages::route('/'),
            'view' => ViewCoupaMessage::route('/{record}'),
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
