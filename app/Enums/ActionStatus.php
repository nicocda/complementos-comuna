<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ActionStatus: string implements HasColor, HasLabel
{
    case Pending = 'pendiente';
    case InProgress = 'en_curso';
    case Done = 'hecha';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En curso',
            self::Done => 'Hecha',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::InProgress => 'warning',
            self::Done => 'success',
        };
    }
}
