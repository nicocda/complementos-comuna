<?php

namespace App\Filament\Resources\Proposals\Schemas;

use App\Enums\ProposalArea;
use App\Enums\ProposalPriority;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProposalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title')
                    ->label('Título')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Descripción')
                    ->required()
                    ->maxLength(5000)
                    ->rows(5)
                    ->columnSpanFull(),
                Select::make('area')
                    ->label('Área')
                    ->options(ProposalArea::class)
                    ->required(),
                Select::make('priority')
                    ->label('Prioridad')
                    ->options(ProposalPriority::class)
                    ->default(ProposalPriority::Medium)
                    ->required(),
                TextInput::make('location')
                    ->label('Barrio o lugar')
                    ->maxLength(150),
                TextInput::make('origin')
                    ->label('Quién la propone')
                    ->helperText('Persona, institución o área. No cargar DNI, teléfonos ni direcciones particulares.')
                    ->maxLength(150),
                Select::make('responsible_id')
                    ->label('Responsable')
                    ->options(fn (?Proposal $record) => ProposalResource::responsibleOptions($record?->responsible_id))
                    ->searchable(),
                DatePicker::make('target_date')
                    ->label('Fecha objetivo'),
                TextInput::make('estimated_budget')
                    ->label('Presupuesto estimado ($)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(999999999999),
            ]);
    }
}
