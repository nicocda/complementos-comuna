<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Filament\Concerns\RunsProposalSteps;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProposalWorkflow;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditProposal extends EditRecord
{
    use RunsProposalSteps;

    protected static string $resource = ProposalResource::class;

    protected static ?string $title = 'Editar propuesta';

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Proposal $record */
        return $this->runStep(fn (ProposalWorkflow $workflow, User $user) => $workflow->update($user, $record, $data));
    }

    protected function getRedirectUrl(): string
    {
        return ProposalResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
