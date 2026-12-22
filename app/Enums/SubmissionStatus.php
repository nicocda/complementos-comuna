<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubmissionStatus: string implements HasColor, HasLabel
{
    case Pending = 'pendiente';
    case Approved = 'aprobada';
    case Rejected = 'rechazada';

    /** Was approved and later voided: the permit is no longer valid. */
    case Revoked = 'anulada';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
            self::Revoked => 'Anulada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Revoked => 'gray',
        };
    }
}
