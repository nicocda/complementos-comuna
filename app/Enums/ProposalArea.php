<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProposalArea: string implements HasLabel
{
    case PublicWorks = 'obras';
    case Services = 'servicios';
    case Environment = 'ambiente';
    case Health = 'salud';
    case Education = 'educacion';
    case CultureAndSport = 'cultura_deporte';
    case SocialDevelopment = 'desarrollo_social';
    case Safety = 'seguridad';
    case Other = 'otra';

    public function getLabel(): string
    {
        return match ($this) {
            self::PublicWorks => 'Obras públicas',
            self::Services => 'Servicios públicos',
            self::Environment => 'Ambiente',
            self::Health => 'Salud',
            self::Education => 'Educación',
            self::CultureAndSport => 'Cultura y deporte',
            self::SocialDevelopment => 'Desarrollo social',
            self::Safety => 'Seguridad y tránsito',
            self::Other => 'Otra',
        };
    }
}
