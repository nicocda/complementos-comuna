<?php

namespace App\Filament\Resources\FuelEntries\Tables;

use App\Enums\FuelProduct;
use App\Enums\UnitStatus;
use App\Models\FuelEntry;
use App\Models\Unit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FuelEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('occurred_on')->orderByDesc('id'))
            ->columns([
                TextColumn::make('occurred_on')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('subject')
                    ->label('Unidad / concepto')
                    ->getStateUsing(fn (FuelEntry $record) => $record->subjectLabel())
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                        ->where('concept', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn (Builder $unit) => $unit
                            ->where('name', 'like', "%{$search}%")
                            ->when(ctype_digit($search), fn (Builder $unit) => $unit->orWhere('internal_number', (int) $search)))))
                    ->wrap(),
                TextColumn::make('product')
                    ->label('Producto')
                    ->badge()
                    ->sortable(),
                TextColumn::make('liters')
                    ->label('Litros')
                    ->numeric(decimalPlaces: 1, decimalSeparator: ',', thousandsSeparator: '.')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('origin')
                    ->label('Origen')
                    ->getStateUsing(fn (FuelEntry $record) => $record->sourceUnit?->label() ?? 'Estación de servicio')
                    ->wrap(),
                TextColumn::make('task')
                    ->label('Tarea')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('creator.name')
                    ->label('Cargó')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('period')
                    ->label('Período')
                    ->schema([
                        DatePicker::make('from')->label('Desde')->default(now()->startOfMonth()),
                        DatePicker::make('until')->label('Hasta')->default(today()),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_on', '<=', $date))),
                SelectFilter::make('unit_id')
                    ->label('Unidad')
                    ->options(fn () => self::unitOptions())
                    ->searchable(),
                SelectFilter::make('product')
                    ->label('Producto')
                    ->options(FuelProduct::groupedOptions())
                    ->multiple(),
                SelectFilter::make('origin')
                    ->label('Origen')
                    ->options(['station' => 'Estación de servicio', 'tank' => 'Tanque'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'station' => $query->whereNull('source_unit_id'),
                        'tank' => $query->whereNotNull('source_unit_id'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
}
