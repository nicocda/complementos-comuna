<?php

namespace App\Filament\Concerns;

use App\Enums\UnitStatus;
use App\Models\Unit;
use Livewire\Attributes\Url;

/**
 * Lets the units list link to a create form with the unit already chosen
 * (`?unidad=<id>`). Only units that the form itself would offer are accepted.
 */
trait ReadsUnitFromQuery
{
    #[Url(as: 'unidad')]
    public ?string $preselectedUnit = null;

    protected function unitFromQuery(): ?Unit
    {
        $id = $this->preselectedUnit;

        if ($id === null || ! ctype_digit($id)) {
            return null;
        }

        return Unit::query()
            ->whereKey((int) $id)
            ->where('status', '!=', UnitStatus::OutOfService)
            ->first();
    }
}
