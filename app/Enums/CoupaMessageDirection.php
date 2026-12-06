<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoupaMessageDirection: string implements HasLabel
{
    case Inbound = 'inbound';

    case Outbound = 'outbound';

    public function getLabel(): string
    {
        return match ($this) {
            self::Inbound => 'Masuk',
            self::Outbound => 'Keluar',
        };
    }
}
