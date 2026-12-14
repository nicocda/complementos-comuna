<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProposalWorkflow;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateProposal extends CreateRecord
{
    protected static string $resource = ProposalResource::class;

    protected static bool $canCreateAnother = false;

    protected static ?string $title = 'Nueva propuesta';

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            return app(ProposalWorkflow::class)->register($user, $data);
        } catch (ValidationException $e) {
            // Map service errors onto the form fields (state path "data.*").
            throw ValidationException::withMessages(
                collect($e->errors())->mapWithKeys(fn (array $messages, string $key) => ["data.{$key}" => $messages])->all(),
            );
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        /** @var Proposal $record */
        $record = $this->getRecord();

        return "Propuesta N° {$record->formattedNumber()} registrada";
    }

    protected function getRedirectUrl(): string
    {
        return ProposalResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
