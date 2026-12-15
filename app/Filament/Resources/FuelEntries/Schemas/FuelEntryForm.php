<?php

namespace App\Filament\Resources\FuelEntries\Schemas;

use App\Enums\FuelProduct;
use App\Enums\UnitStatus;
use App\Enums\UnitType;
use App\Models\Unit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class FuelEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                DatePicker::make('occurred_on')
                    ->label('Fecha')
                    ->default(today())
                    ->maxDate(today())
                    ->required(),
                Select::make('unit_id')
                    ->label('Unidad')
                    ->options(fn () => self::unitOptions())
                    ->searchable()
                    ->live()
                    ->helperText('Si es trabajo sin unidad (pasto, poda), dejalo vacío y completá el concepto.')
                    ->requiredWithout('concept'),
                TextInput::make('concept')
                    ->label('Concepto')
                    ->placeholder('Pasto calles, Poda, Soplador…')
                    ->maxLength(120)
                    ->visible(fn (Get $get) => blank($get('unit_id')))
                    ->required(fn (Get $get) => blank($get('unit_id'))),
                Select::make('product')
                    ->label('Producto')
                    ->options(FuelProduct::groupedOptions())
                    ->required(),
                TextInput::make('liters')
                    ->label('Litros')
                    ->numeric()
                    ->minValue(0.1)
                    ->maxValue(9999.9)
                    ->step(0.1)
                    ->rule('decimal:0,1')
                    ->suffix('lts.')
                    ->required(),
                Select::make('source_unit_id')
                    ->label('Origen')
                    ->options(fn () => self::tankOptions())
                    ->placeholder('Estación de servicio')
                    ->helperText('Si salió de un tanque, elegilo: así no se cuenta dos veces como compra.')
                    ->rule(Rule::exists('units', 'id')->where('type', UnitType::Tank->value))
                    ->different('unit_id'),
                TextInput::make('task')
                    ->label('Tarea / observaciones')
                    ->placeholder('Recolección de basura, campo…')
                    ->maxLength(150),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function unitOptions(): array
    {
        return Unit::query()
            ->where('status', '!=', UnitStatus::OutOfService)
            ->orderByRaw('internal_number is null')
            ->orderBy('internal_number')
            ->get()
            ->mapWithKeys(fn (Unit $unit) => [$unit->getKey() => $unit->label()])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function tankOptions(): array
    {
        return Unit::query()
            ->where('type', UnitType::Tank)
            ->where('status', '!=', UnitStatus::OutOfService)
            ->orderBy('internal_number')
            ->get()
            ->mapWithKeys(fn (Unit $unit) => [$unit->getKey() => $unit->label()])
            ->all();
    }
}
