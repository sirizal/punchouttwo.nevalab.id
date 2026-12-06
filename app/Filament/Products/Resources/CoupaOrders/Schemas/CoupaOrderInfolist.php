<?php

namespace App\Filament\Products\Resources\CoupaOrders\Schemas;

use App\Enums\CoupaOrderStatus;
use App\Models\CoupaOrder;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

class CoupaOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan purchase order')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('order_id')
                            ->label('PO number')
                            ->copyable(),
                        TextEntry::make('requisition_id')
                            ->label('Requisition')
                            ->placeholder('—'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (CoupaOrderStatus $state): string => match ($state) {
                                CoupaOrderStatus::Received => 'info',
                                CoupaOrderStatus::Confirmed => 'success',
                                CoupaOrderStatus::Shipped => 'warning',
                                CoupaOrderStatus::Invoiced => 'primary',
                                CoupaOrderStatus::Cancelled => 'danger',
                            }),
                        TextEntry::make('order_date')
                            ->label('Order date')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('total')
                            ->money(fn (CoupaOrder $record): string => $record->currency),
                        TextEntry::make('currency')
                            ->label('Currency'),
                        TextEntry::make('deployment_mode')
                            ->label('Deployment mode')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'production' ? 'success' : 'gray'),
                        TextEntry::make('payload_id')
                            ->label('Payload ID')
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label('Received at')
                            ->dateTime('d M Y H:i'),
                    ]),
                Section::make('Alamat')
                    ->columns(2)
                    ->schema([
                        KeyValueEntry::make('ship_to')
                            ->label('Ship to')
                            ->emptyMessage('Tidak ada data'),
                        KeyValueEntry::make('bill_to')
                            ->label('Bill to')
                            ->emptyMessage('Tidak ada data'),
                    ]),
                Section::make('Payload PO (cXML)')
                    ->collapsed()
                    ->schema([
                        TextEntry::make('raw_request')
                            ->label('Raw request')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable()
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'whitespace-pre-wrap break-all text-xs']),
                    ]),
            ]);
    }
}
