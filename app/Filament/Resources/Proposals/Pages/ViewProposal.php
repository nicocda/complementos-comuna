<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Enums\ProposalStatus;
use App\Filament\Concerns\RunsProposalSteps;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProposalWorkflow;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\On;

class ViewProposal extends ViewRecord
{
    use RunsProposalSteps;

    protected static string $resource = ProposalResource::class;

    public function getTitle(): string
    {
        return "N° {$this->proposal()->formattedNumber()} · {$this->proposal()->title}";
    }

    /**
     * The logbook and action plan are separate components; refresh when they change something.
     */
    #[On('proposal-updated')]
    public function refreshProposal(): void
    {
        $this->proposal()->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->changeStatusAction(),
            EditAction::make()->color('gray'),
        ];
    }

    private function changeStatusAction(): Action
    {
        return Action::make('changeStatus')
            ->label('Cambiar estado')
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize('changeStatus')
            ->modalHeading('Cambiar estado')
            ->schema([
                Select::make('status')
                    ->label('Nuevo estado')
                    ->options(fn () => $this->statusOptions())
                    ->required()
                    ->live(),
                Textarea::make('comment')
                    ->label('Comentario')
                    ->helperText('Obligatorio al rechazar, pausar o completar.')
                    ->required(function (Get $get): bool {
                        $status = $get('status');
                        $status = is_string($status) ? ProposalStatus::tryFrom($status) : $status;

                        return $status !== null && ProposalWorkflow::requiresComment($status);
                    })
                    ->maxLength(2000),
            ])
            ->action(function (array $data) {
                $status = $data['status'] instanceof ProposalStatus ? $data['status'] : ProposalStatus::from($data['status']);

                $this->record = $this->runStep(
                    fn (ProposalWorkflow $workflow, User $user) => $workflow->changeStatus($user, $this->proposal(), $status, $data['comment'] ?? null),
                );

                Notification::make()->title("Estado: {$status->getLabel()}")->success()->send();
            });
    }

    /**
     * Only the statuses this user is allowed to move the proposal to.
     *
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        $proposal = $this->proposal();

        return collect($proposal->nextStatuses())
            ->filter(fn (ProposalStatus $status) => auth()->user()?->can(ProposalWorkflow::permissionFor($proposal, $status)))
            ->mapWithKeys(fn (ProposalStatus $status) => [$status->value => $status->getLabel()])
            ->all();
    }

    private function proposal(): Proposal
    {
        /** @var Proposal $record */
        $record = $this->getRecord();

        return $record;
    }
}
