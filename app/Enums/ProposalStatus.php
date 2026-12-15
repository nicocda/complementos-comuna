<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ProposalStatus: string implements HasColor, HasLabel
{
    case Submitted = 'presentada';
    case UnderReview = 'en_evaluacion';
    case Approved = 'aprobada';
    case InProgress = 'en_ejecucion';
    case OnHold = 'en_pausa';
    case Completed = 'completada';
    case Rejected = 'rechazada';

    public function getLabel(): string
    {
        return match ($this) {
            self::Submitted => 'Presentada',
            self::UnderReview => 'En evaluación',
            self::Approved => 'Aprobada',
            self::InProgress => 'En ejecución',
            self::OnHold => 'En pausa',
            self::Completed => 'Completada',
            self::Rejected => 'Rechazada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::UnderReview => 'warning',
            self::Approved, self::InProgress => 'primary',
            self::OnHold => 'gray',
            self::Completed => 'success',
            self::Rejected => 'danger',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, self::finalCases(), true);
    }

    /**
     * Resuming a paused proposal depends on where it was, see Proposal::nextStatuses().
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::Rejected],
            self::UnderReview => [self::Approved, self::Rejected, self::OnHold],
            self::Approved => [self::InProgress, self::OnHold],
            self::InProgress => [self::Completed, self::OnHold],
            self::OnHold => [self::Rejected],
            self::Completed, self::Rejected => [],
        };
    }

    /**
     * @return list<self>
     */
    public static function finalCases(): array
    {
        return [self::Completed, self::Rejected];
    }

    /**
     * @return list<self>
     */
    public static function openCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => ! $status->isFinal()));
    }
}
