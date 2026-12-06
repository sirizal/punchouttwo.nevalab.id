<?php

namespace App\Filament\Products\Resources\CoupaMessages\Tables;

use App\Enums\CoupaMessageDirection;
use App\Models\CoupaMessage;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CoupaMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),
                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (CoupaMessageDirection $state): string => $state === CoupaMessageDirection::Inbound ? 'info' : 'success'),
                TextColumn::make('document_type')
                    ->label('Document')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('http_status')
                    ->label('HTTP')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state < 300 => 'success',
                        $state < 500 => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('payload_id')
                    ->label('Payload ID')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->limit(18),
                TextColumn::make('duration_ms')
                    ->label('Duration')
                    ->suffix(' ms')
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(40)
                    ->placeholder('—')
                    ->color('danger')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('direction')
                    ->options(CoupaMessageDirection::class),
                SelectFilter::make('document_type')
                    ->label('Document')
                    ->options(fn (): array => CoupaMessage::query()
                        ->distinct()
                        ->orderBy('document_type')
                        ->pluck('document_type', 'document_type')
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
