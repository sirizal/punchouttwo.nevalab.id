<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PunchOutOperation: string implements HasLabel
{
    case Create = 'create';

    case Inspect = 'inspect';

    case Edit = 'edit';

    public function getLabel(): string
    {
        return match ($this) {
            self::Create => 'Create',
            self::Inspect => 'Inspect (read-only)',
            self::Edit => 'Edit',
        };
    }

    public function isReadOnly(): bool
    {
        return $this === self::Inspect;
    }
}
