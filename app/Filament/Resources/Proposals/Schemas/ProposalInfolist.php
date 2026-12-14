<?php

namespace App\Filament\Resources\Proposals\Schemas;

use App\Models\Proposal;
use App\Models\ProposalEvent;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProposalInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Propuesta')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('status')->label('Estado')->badge(),
                        TextEntry::make('priority')->label('Prioridad')->badge(),
                        TextEntry::make('progress')
                            ->label('Avance de las acciones')
                            ->state(fn (Proposal $record) => $record->progress() === null ? null : "{$record->progress()}%")
                            ->placeholder('Sin acciones cargadas'),
                        TextEntry::make('responsible.name')->label('Responsable')->placeholder('Sin asignar'),
                        TextEntry::make('target_date')
                            ->label('Fecha objetivo')
                            ->date('d/m/Y')
                            ->color(fn (Proposal $record) => $record->isOverdue() ? 'danger' : null)
                            ->placeholder('Sin fecha'),
                        TextEntry::make('estimated_budget')
                            ->label('Presupuesto estimado')
                            ->money('ARS', locale: 'es_AR')
                            ->placeholder('Sin estimar'),
                        TextEntry::make('area')->label('Área'),
                        TextEntry::make('location')->label('Barrio o lugar')->placeholder('—'),
                        TextEntry::make('origin')->label('Quién la propone')->placeholder('—'),
                        TextEntry::make('description')->label('Descripción')->columnSpanFull(),
                        TextEntry::make('creator.name')->label('Cargada por'),
                        TextEntry::make('created_at')->label('Fecha de carga')->dateTime('d/m/Y H:i'),
                    ]),
                Section::make('Historial de cambios')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        RepeatableEntry::make('events')
                            ->hiddenLabel()
                            ->columns(4)
                            ->schema([
                                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                                TextEntry::make('user.name')->label('Usuario')->placeholder('—'),
                                TextEntry::make('to_status')
                                    ->label('Estado')
                                    ->badge(),
                                TextEntry::make('comment')
                                    ->label('Detalle')
                                    ->placeholder(fn (ProposalEvent $record) => $record->from_status === null ? 'Propuesta presentada' : '—'),
                            ]),
                    ]),
            ]);
    }
}
