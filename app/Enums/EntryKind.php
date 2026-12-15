<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EntryKind: string implements HasColor, HasLabel
{
    case Conversation = 'conversacion';
    case Work = 'gestion';
    case Decision = 'decision';
    case Note = 'nota';

    public function getLabel(): string
    {
        return match ($this) {
            self::Conversation => 'Conversación o reunión',
            self::Work => 'Gestión realizada',
            self::Decision => 'Decisión',
            self::Note => 'Nota',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Conversation => 'info',
            self::Work => 'primary',
            self::Decision => 'success',
            self::Note => 'gray',
        };
    }
}
