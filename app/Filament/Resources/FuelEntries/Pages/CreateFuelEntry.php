<?php

namespace App\Filament\Resources\FuelEntries\Pages;

use App\Filament\Concerns\ReadsUnitFromQuery;
use App\Filament\Resources\FuelEntries\FuelEntryResource;
use App\Models\FuelEntry;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFuelEntry extends CreateRecord
{
    use ReadsUnitFromQuery;

    protected static string $resource = FuelEntryResource::class;

    protected static ?string $title = 'Nueva carga';

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        // Default state first (today's date), then the pre-selected unit on top.
        $this->form->fill();

        if ($unit = $this->unitFromQuery()) {
            $this->data['unit_id'] = $unit->getKey();
        }

        $this->callHook('afterFill');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $entry = new FuelEntry($data);
        // Not mass assignable: the author is always the signed-in user.
        $entry->created_by = (int) auth()->id();
        $entry->save();

        return $entry;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Carga registrada';
    }
}
