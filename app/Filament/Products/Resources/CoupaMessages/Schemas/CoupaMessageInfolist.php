<?php

namespace App\Filament\Products\Resources\CoupaMessages\Schemas;

use App\Enums\CoupaMessageDirection;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

class CoupaMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan pesan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('direction')
                            ->badge()
                            ->color(fn (CoupaMessageDirection $state): string => $state === CoupaMessageDirection::Inbound ? 'info' : 'success'),
                        TextEntry::make('document_type')
                            ->label('Document'),
                        TextEntry::make('http_status')
                            ->label('HTTP status')
                            ->badge()
                            ->placeholder('—'),
                        TextEntry::make('payload_id')
                            ->label('Payload ID')
                            ->placeholder('—')
                            ->copyable(),
                        TextEntry::make('related_type')
                            ->label('Related to')
                            ->placeholder('—'),
                        TextEntry::make('duration_ms')
                            ->label('Duration')
                            ->suffix(' ms')
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label('Time')
                            ->dateTime('d M Y H:i:s'),
                    ]),
                Section::make('Error')
                    ->visible(fn ($record): bool => filled($record?->error_message))
                    ->schema([
                        TextEntry::make('error_message')
                            ->label('Error message')
                            ->color('danger')
                            ->columnSpanFull(),
                    ]),
                Section::make('Request body')
                    ->collapsed()
                    ->schema([
                        TextEntry::make('request_body')
                            ->label('Request')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable()
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'whitespace-pre-wrap break-all text-xs']),
                    ]),
                Section::make('Response body')
                    ->collapsed()
                    ->schema([
                        TextEntry::make('response_body')
                            ->label('Response')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable()
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'whitespace-pre-wrap break-all text-xs']),
                    ]),
            ]);
    }
}
