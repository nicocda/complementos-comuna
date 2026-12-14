<?php

namespace App\Filament\Resources\Proposals\RelationManagers;

use App\Enums\ActionStatus;
use App\Filament\Concerns\RunsProposalSteps;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\ProposalAction;
use App\Models\User;
use App\Services\ProposalWorkflow;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Action plan: what has to be done, who does it and by when.
 */
class ActionsRelationManager extends RelationManager
{
    use RunsProposalSteps;

    protected static string $relationship = 'actions';

    protected static ?string $title = 'Acciones';

    protected static ?string $modelLabel = 'acción';

    protected static ?string $pluralModelLabel = 'acciones';

    /** Actions are managed from the proposal's view page. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('description')
                    ->label('Qué hay que hacer')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('responsible_id')
                    ->label('Quién lo hace')
                    ->options(fn (?ProposalAction $record) => ProposalResource::responsibleOptions($record?->responsible_id))
                    ->searchable(),
                DatePicker::make('due_date')
                    ->label('Vence'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Acciones')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['responsible', 'proposal']))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('id'))
            ->columns([
                TextColumn::make('description')->label('Qué hay que hacer')->wrap()->searchable(),
                TextColumn::make('responsible.name')->label('Quién lo hace')->placeholder('Sin asignar'),
                TextColumn::make('due_date')
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->color(fn (ProposalAction $record) => $record->isOverdue() ? 'danger' : null)
                    ->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('completed_on')->label('Terminada')->date('d/m/Y')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar acción')
                    ->authorize(fn () => auth()->user()?->can('update', $this->proposal()) ?? false)
                    ->using(function (array $data): ProposalAction {
                        $action = $this->runStep(
                            fn (ProposalWorkflow $workflow, User $user) => $workflow->addAction($user, $this->proposal(), $data),
                        );
                        $this->dispatch('proposal-updated');

                        return $action;
                    }),
            ])
            ->recordActions([
                Action::make('setStatus')
                    ->label('Cambiar estado')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->authorize('changeStatus')
                    ->fillForm(fn (ProposalAction $record) => ['status' => $record->status])
                    ->schema([
                        Select::make('status')->label('Estado')->options(ActionStatus::class)->required(),
                    ])
                    ->action(function (ProposalAction $record, array $data) {
                        $status = $data['status'] instanceof ActionStatus ? $data['status'] : ActionStatus::from($data['status']);

                        $this->runStep(
                            fn (ProposalWorkflow $workflow, User $user) => $workflow->setActionStatus($user, $record, $status),
                        );
                        $this->dispatch('proposal-updated');
                    }),
                EditAction::make()
                    ->using(function (ProposalAction $record, array $data) {
                        $this->runStep(
                            fn (ProposalWorkflow $workflow, User $user) => $workflow->updateAction($user, $record, $data),
                        );
                        $this->dispatch('proposal-updated');

                        return $record;
                    }),
                DeleteAction::make()
                    ->using(function (ProposalAction $record): bool {
                        $this->runStep(
                            fn (ProposalWorkflow $workflow, User $user) => $workflow->deleteAction($user, $record),
                        );
                        $this->dispatch('proposal-updated');

                        return true;
                    }),
            ]);
    }

    private function proposal(): Proposal
    {
        /** @var Proposal $proposal */
        $proposal = $this->getOwnerRecord();

        return $proposal;
    }
}
