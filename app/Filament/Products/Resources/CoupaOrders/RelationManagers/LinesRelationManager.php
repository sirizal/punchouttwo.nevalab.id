<?php

namespace App\Filament\Products\Resources\CoupaOrders\RelationManagers;

use App\Enums\CoupaLineConfirmationStatus;
use App\Models\CoupaOrderLine;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Baris pesanan';

    protected static ?string $recordTitleAttribute = 'sku';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('order'))
            ->recordTitleAttribute('sku')
            ->columns([
                TextColumn::make('line_number')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('description')
                    ->limit(50)
                    ->wrap(),
                TextColumn::make('quantity')
                    ->numeric(decimalPlaces: 4)
                    ->alignEnd(),
                TextColumn::make('uom')
                    ->label('UOM'),
                TextColumn::make('unit_price')
                    ->label('Unit price')
                    ->money(fn (CoupaOrderLine $record): string => $record->order?->currency ?? 'IDR'),
                TextColumn::make('line_total')
                    ->label('Line total')
                    ->money(fn (CoupaOrderLine $record): string => $record->order?->currency ?? 'IDR'),
                TextColumn::make('confirmation_status')
                    ->label('Confirmation')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn (CoupaLineConfirmationStatus $state): string => match ($state) {
                        CoupaLineConfirmationStatus::Pending => 'warning',
                        CoupaLineConfirmationStatus::Accepted => 'success',
                        CoupaLineConfirmationStatus::Rejected => 'danger',
                        CoupaLineConfirmationStatus::Backordered => 'info',
                    }),
                TextColumn::make('confirmed_quantity')
                    ->label('Confirmed')
                    ->numeric(decimalPlaces: 4)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('promised_date')
                    ->label('Promised date')
                    ->dateTime('d M Y')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->paginated(false);
    }
}
