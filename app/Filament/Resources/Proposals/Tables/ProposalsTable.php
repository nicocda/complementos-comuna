<?php

namespace App\Filament\Resources\Proposals\Tables;

use App\Enums\ProposalArea;
use App\Enums\ProposalPriority;
use App\Enums\ProposalStatus;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('number', 'desc')
            ->groups([
                Group::make('area')->label('Área')->collapsible(),
            ])
            ->columns([
                TextColumn::make('number')
                    ->label('N°')
                    ->formatStateUsing(fn (Proposal $record) => $record->formattedNumber())
                    ->sortable()
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Propuesta')
                    ->description(fn (Proposal $record) => $record->location)
                    ->searchable(['title', 'location'])
                    ->wrap(),
                TextColumn::make('status')->label('Estado')->badge()->sortable(),
                TextColumn::make('area')->label('Área')->toggleable(),
                TextColumn::make('priority')->label('Prioridad')->badge()->toggleable(),
                TextColumn::make('responsible.name')->label('Responsable')->placeholder('Sin asignar'),
                TextColumn::make('progress')
                    ->label('Avance')
                    ->state(fn (Proposal $record) => $record->progress() === null
                        ? null
                        : "{$record->getAttribute('done_actions_count')}/{$record->getAttribute('actions_count')} ({$record->progress()}%)")
                    ->placeholder('Sin acciones'),
                TextColumn::make('entries_max_happened_on')
                    ->label('Última novedad')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('target_date')
                    ->label('Fecha objetivo')
                    ->date('d/m/Y')
                    ->color(fn (Proposal $record) => $record->isOverdue() ? 'danger' : null)
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(ProposalStatus::class)->multiple(),
                SelectFilter::make('area')->label('Área')->options(ProposalArea::class),
                SelectFilter::make('priority')->label('Prioridad')->options(ProposalPriority::class),
                SelectFilter::make('responsible_id')
                    ->label('Responsable')
                    ->options(fn () => ProposalResource::responsibleOptions())
                    ->searchable(),
                Filter::make('overdue')
                    ->label('Atrasadas')
                    ->toggle()
                    ->query(function (Builder $query) {
                        /** @var Builder<Proposal> $query */
                        return $query->overdue();
                    }),
                Filter::make('mine')
                    ->label('Donde participo')
                    ->toggle()
                    ->query(function (Builder $query) {
                        /** @var User $user */
                        $user = auth()->user();

                        /** @var Builder<Proposal> $query */
                        return $query->involving($user);
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
