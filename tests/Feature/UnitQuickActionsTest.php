<?php

namespace Tests\Feature;

use App\Enums\UnitStatus;
use App\Filament\Resources\FuelEntries\FuelEntryResource;
use App\Filament\Resources\FuelEntries\Pages\CreateFuelEntry;
use App\Filament\Resources\RepairRequests\Pages\CreateRepairRequest;
use App\Filament\Resources\RepairRequests\RepairRequestResource;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Models\Driver;
use App\Models\Unit;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UnitQuickActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_units_list_links_to_forms_with_the_unit_chosen(): void
    {
        $unit = Unit::factory()->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::test(ListUnits::class)
            ->assertTableActionVisible('fuel', $unit)
            ->assertTableActionHasUrl('fuel', FuelEntryResource::getUrl('create', ['unidad' => $unit->getKey()]), $unit)
            ->assertTableActionVisible('repair', $unit)
            ->assertTableActionHasUrl('repair', RepairRequestResource::getUrl('create', ['unidad' => $unit->getKey()]), $unit);
    }

    public function test_quick_actions_follow_permissions(): void
    {
        $unit = Unit::factory()->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));

        Livewire::test(ListUnits::class)
            ->assertTableActionHidden('fuel', $unit)
            ->assertTableActionHidden('repair', $unit);
    }

    public function test_fuel_form_opens_with_unit_and_today(): void
    {
        $unit = Unit::factory()->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::withQueryParams(['unidad' => $unit->getKey()])
            ->test(CreateFuelEntry::class)
            ->assertSchemaStateSet(['unit_id' => $unit->getKey(), 'occurred_on' => today()->toDateString()]);
    }

    public function test_repair_form_opens_with_unit_driver_and_today(): void
    {
        $unit = Unit::factory()->create();
        $driver = Driver::factory()->create(['is_active' => true]);
        $unit->drivers()->attach($driver);
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::withQueryParams(['unidad' => $unit->getKey()])
            ->test(CreateRepairRequest::class)
            ->assertSchemaStateSet(['unit_id' => $unit->getKey(), 'driver_id' => $driver->getKey(), 'detected_on' => today()->toDateString()]);
    }

    public function test_driver_is_not_preselected_when_ambiguous(): void
    {
        $unit = Unit::factory()->create();
        $unit->drivers()->attach(Driver::factory()->count(2)->create(['is_active' => true]));
        $inactive = Driver::factory()->create(['is_active' => false]);
        $unit->drivers()->attach($inactive);
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::withQueryParams(['unidad' => $unit->getKey()])
            ->test(CreateRepairRequest::class)
            ->assertSchemaStateSet(['unit_id' => $unit->getKey(), 'driver_id' => null]);
    }

    public function test_invalid_or_out_of_service_units_are_ignored(): void
    {
        $retired = Unit::factory()->create(['status' => UnitStatus::OutOfService]);
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        foreach ([$retired->getKey(), 'abc', '999999'] as $value) {
            Livewire::withQueryParams(['unidad' => $value])
                ->test(CreateFuelEntry::class)
                ->assertSchemaStateSet(['unit_id' => null]);
        }
    }
}
