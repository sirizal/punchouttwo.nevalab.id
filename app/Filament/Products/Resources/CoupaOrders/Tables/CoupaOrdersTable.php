<?php

namespace App\Filament\Products\Resources\CoupaOrders\Tables;

use App\Enums\CoupaOrderStatus;
use App\Models\CoupaOrder;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CoupaOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_id')
                    ->label('PO number')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('requisition_id')
                    ->label('Requisition')
                    ->searchable()
                    ->toggleable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (CoupaOrderStatus $state): string => match ($state) {
                        CoupaOrderStatus::Received => 'info',
                        CoupaOrderStatus::Confirmed => 'success',
                        CoupaOrderStatus::Shipped => 'warning',
                        CoupaOrderStatus::Invoiced => 'primary',
                        CoupaOrderStatus::Cancelled => 'danger',
                    }),
                TextColumn::make('order_date')
                    ->label('Order date')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('total')
                    ->money(fn (CoupaOrder $record): string => $record->currency)
                    ->sortable(),
                TextColumn::make('lines_count')
                    ->label('Lines')
                    ->counts('lines')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('deployment_mode')
                    ->label('Mode')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'production' ? 'success' : 'gray')
                    ->toggleable(),
                TextColumn::make('payload_id')
                    ->label('Payload ID')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->limit(18),
                TextColumn::make('created_at')
                    ->label('Received at')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(CoupaOrderStatus::class),
                SelectFilter::make('deployment_mode')
                    ->label('Deployment mode')
                    ->options([
                        'test' => 'Test',
                        'production' => 'Production',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
