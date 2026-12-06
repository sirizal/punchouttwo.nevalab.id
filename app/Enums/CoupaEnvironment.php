<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoupaEnvironment: string implements HasLabel
{
    case Test = 'test';

    case Production = 'production';

    public function getLabel(): string
    {
        return match ($this) {
            self::Test => 'Test',
            self::Production => 'Production',
        };
    }
}
