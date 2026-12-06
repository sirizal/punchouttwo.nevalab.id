<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoupaLineConfirmationStatus: string implements HasLabel
{
    case Pending = 'pending';

    case Accepted = 'accepted';

    case Rejected = 'rejected';

    case Backordered = 'backordered';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu konfirmasi',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
            self::Backordered => 'Backorder',
        };
    }
}
