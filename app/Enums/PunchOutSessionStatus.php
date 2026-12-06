<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PunchOutSessionStatus: string implements HasLabel
{
    case Pending = 'pending';

    case Active = 'active';

    case Returned = 'returned';

    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu dibuka',
            self::Active => 'Aktif',
            self::Returned => 'Sudah dikembalikan',
            self::Expired => 'Kedaluwarsa',
        };
    }
}
