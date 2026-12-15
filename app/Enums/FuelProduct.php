<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Products tracked in the monthly fuel and lubricants sheet. Everything is measured in liters.
 */
enum FuelProduct: string implements HasColor, HasLabel
{
    case Diesel = 'gasoil';
    case InfiniaDiesel = 'infinia_diesel';
    case MixedPetrol = 'nafta_mezcla';
    case PurePetrol = 'nafta_pura';
    case InfiniaPetrol = 'nafta_infinia';
    case SuperPetrol = 'nafta_super';
    case Oil15W40 = 'aceite_15w40';
    case Hydraulic19 = 'hidro_19';
    case Hydraulic68 = 'hidro_68';
    case HydraulicAtf = 'hidro_atf';

    public function getLabel(): string
    {
        return match ($this) {
            self::Diesel => 'Gas-oil',
            self::InfiniaDiesel => 'Infinia Diesel',
            self::MixedPetrol => 'Nafta mezcla',
            self::PurePetrol => 'Nafta pura',
            self::InfiniaPetrol => 'Nafta Infinia',
            self::SuperPetrol => 'Nafta Súper',
            self::Oil15W40 => 'Aceite 15W40',
            self::Hydraulic19 => 'Hidráulico 19',
            self::Hydraulic68 => 'Hidráulico 68',
            self::HydraulicAtf => 'Hidráulico ATF',
        };
    }

    public function getColor(): string
    {
        return $this->isFuel() ? 'warning' : 'info';
    }

    public function isFuel(): bool
    {
        return ! $this->isLubricant();
    }

    public function isLubricant(): bool
    {
        return in_array($this, [self::Oil15W40, self::Hydraulic19, self::Hydraulic68, self::HydraulicAtf], true);
    }

    /**
     * @return list<self>
     */
    public static function fuels(): array
    {
        return array_values(array_filter(self::cases(), fn (self $product) => $product->isFuel()));
    }

    /**
     * @return list<self>
     */
    public static function lubricants(): array
    {
        return array_values(array_filter(self::cases(), fn (self $product) => $product->isLubricant()));
    }

    /**
     * Options grouped for a select: fuels first, then lubricants.
     *
     * @return array<string, array<string, string>>
     */
    public static function groupedOptions(): array
    {
        $labels = fn (array $products): array => collect($products)
            ->mapWithKeys(fn (self $product) => [$product->value => $product->getLabel()])
            ->all();

        return ['Combustibles' => $labels(self::fuels()), 'Lubricantes' => $labels(self::lubricants())];
    }
}
