<?php

namespace App\Filament\Resources\RepairRequests\Pages;

use App\Filament\Concerns\ReadsUnitFromQuery;
use App\Filament\Resources\RepairRequests\RepairRequestResource;
use App\Models\RepairRequest;
use App\Models\User;
use App\Services\RepairWorkflow;
use App\Support\Permissions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateRepairRequest extends CreateRecord
{
    use ReadsUnitFromQuery;

    protected static string $resource = RepairRequestResource::class;

    protected static bool $canCreateAnother = false;

    protected static ?string $title = 'Nuevo aviso de reparación';

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $state = [];
        $unit = $this->unitFromQuery();

        if ($unit) {
            $state['unit_id'] = $unit->getKey();

            // Same rule as the form: only users who pick the driver get one pre-selected.
            if (auth()->user()?->can(Permissions::REPAIRS_VIEW_ALL) && ($driverId = $unit->soleActiveDriverId())) {
                $state['driver_id'] = $driverId;
            }
        }

        // Default state first (today's date), then the pre-selected values on top.
        $this->form->fill();
        $this->data = [...$this->data, ...$state];

        $this->callHook('afterFill');
    }

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            return app(RepairWorkflow::class)->report($user, $data);
        } catch (ValidationException $e) {
            // Map service errors onto the form fields (state path "data.*").
            throw ValidationException::withMessages(
                collect($e->errors())->mapWithKeys(fn (array $messages, string $key) => ["data.{$key}" => $messages])->all(),
            );
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        /** @var RepairRequest $record */
        $record = $this->getRecord();

        return "Aviso N° {$record->formattedNumber()} registrado";
    }

    protected function getRedirectUrl(): string
    {
        return RepairRequestResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
