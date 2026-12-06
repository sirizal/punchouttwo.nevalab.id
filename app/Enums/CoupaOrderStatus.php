<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoupaOrderStatus: string implements HasLabel
{
    case Received = 'received';

    case Confirmed = 'confirmed';

    case Shipped = 'shipped';

    case Invoiced = 'invoiced';

    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Received => 'Diterima',
            self::Confirmed => 'Dikonfirmasi',
            self::Shipped => 'Dikirim',
            self::Invoiced => 'Ditagih',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
