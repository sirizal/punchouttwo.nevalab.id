<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoupaDocumentStatus: string implements HasLabel
{
    case Draft = 'draft';

    case Queued = 'queued';

    case Sent = 'sent';

    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Queued => 'Dalam antrean',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
        };
    }
}
