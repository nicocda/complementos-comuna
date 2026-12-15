<?php

namespace App\Filament\Resources\Proposals\RelationManagers;

use App\Enums\EntryKind;
use App\Filament\Concerns\RunsProposalSteps;
use App\Models\Proposal;
use App\Models\ProposalEntry;
use App\Models\User;
use App\Services\ProposalWorkflow;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Logbook: what was done, who was spoken to and what was decided.
 */
class EntriesRelationManager extends RelationManager
{
    use RunsProposalSteps;

    protected static string $relationship = 'entries';

    protected static ?string $title = 'Bitácora';

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'registros';

    /** Entries are added from the proposal's view page. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('kind')
                    ->label('Tipo')
                    ->options(EntryKind::class)
                    ->default(EntryKind::Conversation)
                    ->required(),
                DatePicker::make('happened_on')
                    ->label('Fecha')
                    ->default(today())
                    ->maxDate(today())
                    ->required(),
                TextInput::make('contacts')
                    ->label('Con quién se habló')
                    ->helperText('Nombres o instituciones. No cargar DNI ni teléfonos.')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('detail')
                    ->label('Qué se hizo o se habló')
                    ->required()
                    ->maxLength(5000)
                    ->rows(4)
                    ->columnSpanFull(),
                Textarea::make('decision')
                    ->label('Qué se decidió')
                    ->maxLength(2000)
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Bitácora')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['author', 'proposal']))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('happened_on')->orderByDesc('id'))
            ->columns([
                TextColumn::make('happened_on')->label('Fecha')->date('d/m/Y'),
                TextColumn::make('kind')->label('Tipo')->badge(),
                TextColumn::make('detail')->label('Qué se hizo o se habló')->wrap()->searchable(),
                TextColumn::make('contacts')->label('Con quién')->wrap()->searchable()->placeholder('—'),
                TextColumn::make('decision')->label('Qué se decidió')->wrap()->searchable()->placeholder('—'),
                TextColumn::make('author.name')->label('Cargó'),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Tipo')->options(EntryKind::class),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar registro')
                    ->modalHeading('Agregar a la bitácora')
                    ->createAnother(false)
                    ->authorize(fn () => auth()->user()?->can('addEntry', $this->proposal()) ?? false)
                    ->using(function (array $data): ProposalEntry {
                        $entry = $this->runStep(
                            fn (ProposalWorkflow $workflow, User $user) => $workflow->addEntry($user, $this->proposal(), $data),
                        );
                        $this->dispatch('proposal-updated');

                        return $entry;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (ProposalEntry $record, array $data) => $this->runStep(
                        fn (ProposalWorkflow $workflow, User $user) => $workflow->updateEntry($user, $record, $data),
                    )),
            ]);
    }

    private function proposal(): Proposal
    {
        /** @var Proposal $proposal */
        $proposal = $this->getOwnerRecord();

        return $proposal;
    }
}
