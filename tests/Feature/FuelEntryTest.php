<?php

namespace Tests\Feature;

use App\Enums\FuelProduct;
use App\Enums\UnitType;
use App\Filament\Pages\FuelSummaryPage;
use App\Filament\Resources\FuelEntries\Pages\CreateFuelEntry;
use App\Filament\Resources\FuelEntries\Pages\EditFuelEntry;
use App\Filament\Resources\FuelEntries\Pages\ListFuelEntries;
use App\Models\FuelEntry;
use App\Models\Unit;
use App\Models\User;
use App\Services\FuelSummary;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class FuelEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->travelTo(Carbon::create(2026, 9, 20, 10));
    }

    private function tank(): Unit
    {
        return Unit::factory()->create(['type' => UnitType::Tank, 'name' => 'Tanque', 'internal_number' => 27]);
    }

    public function test_permissions_by_role(): void
    {
        $entry = FuelEntry::factory()->create();

        $expected = [
            // role => [view, log, delete]
            Permissions::ROLE_ADMIN => [true, true, true],
            Permissions::ROLE_SUPERVISOR => [true, true, false],
            Permissions::ROLE_SUPERIOR => [true, false, false],
            Permissions::ROLE_DRIVER => [false, false, false],
            Permissions::ROLE_PLANNER => [false, false, false],
        ];

        foreach ($expected as $role => [$view, $log, $delete]) {
            $user = $this->userWithRole($role);

            $this->assertSame($view, $user->can('viewAny', FuelEntry::class), "{$role} view");
            $this->assertSame($log, $user->can('create', FuelEntry::class), "{$role} create");
            $this->assertSame($log, $user->can('update', $entry), "{$role} update");
            $this->assertSame($delete, $user->can('delete', $entry), "{$role} delete");
        }
    }

    public function test_pages_are_reachable_only_with_permission(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));
        $this->get('/admin/combustibles')->assertOk();
        $this->get('/admin/combustibles/create')->assertOk();
        $this->get('/admin/combustibles-resumen')->assertOk();

        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));
        $this->get('/admin/combustibles')->assertOk();
        $this->get('/admin/combustibles/create')->assertForbidden();

        $this->actingAs($this->userWithRole(Permissions::ROLE_DRIVER));
        $this->get('/admin/combustibles')->assertForbidden();
        $this->get('/admin/combustibles-resumen')->assertForbidden();
    }

    public function test_log_a_load_for_a_unit(): void
    {
        $supervisor = $this->userWithRole(Permissions::ROLE_SUPERVISOR);
        $unit = Unit::factory()->create();
        $this->actingAs($supervisor);

        Livewire::test(CreateFuelEntry::class)
            ->fillForm(['unit_id' => $unit->id, 'product' => FuelProduct::Diesel->value, 'liters' => '47.5', 'task' => 'Recolección de basura'])
            ->call('create')
            ->assertHasNoFormErrors();

        $entry = FuelEntry::query()->sole();
        $this->assertSame($unit->id, $entry->unit_id);
        $this->assertSame(FuelProduct::Diesel, $entry->product);
        $this->assertSame('47.5', $entry->liters);
        $this->assertNull($entry->source_unit_id);
        $this->assertSame($supervisor->id, $entry->created_by);
        $this->assertSame('2026-09-20', $entry->occurred_on->toDateString());
    }

    public function test_a_load_needs_a_unit_or_a_concept(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::test(CreateFuelEntry::class)
            ->fillForm(['product' => FuelProduct::MixedPetrol->value, 'liters' => 13])
            ->call('create')
            ->assertHasFormErrors(['concept']);

        Livewire::test(CreateFuelEntry::class)
            ->fillForm(['concept' => 'Pasto calles', 'product' => FuelProduct::MixedPetrol->value, 'liters' => 13])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(FuelEntry::query()->sole()->unit_id);
    }

    public function test_liters_are_validated(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));
        $unit = Unit::factory()->create();

        foreach (['0', '-5', '10000', '12.55', 'abc'] as $liters) {
            Livewire::test(CreateFuelEntry::class)
                ->fillForm(['unit_id' => $unit->id, 'product' => FuelProduct::Diesel->value, 'liters' => $liters])
                ->call('create')
                ->assertHasFormErrors(['liters']);
        }

        $this->assertSame(0, FuelEntry::query()->count());
    }

    public function test_future_dates_are_rejected(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::test(CreateFuelEntry::class)
            ->fillForm(['occurred_on' => '2026-09-25', 'unit_id' => Unit::factory()->create()->id, 'product' => FuelProduct::Diesel->value, 'liters' => 10])
            ->call('create')
            ->assertHasFormErrors(['occurred_on']);
    }

    public function test_the_source_must_be_a_tank_and_not_the_same_unit(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));
        $unit = Unit::factory()->create(['type' => UnitType::Truck]);
        $tank = $this->tank();
        $fill = ['product' => FuelProduct::Diesel->value, 'liters' => 40];

        Livewire::test(CreateFuelEntry::class)
            ->fillForm([...$fill, 'unit_id' => $tank->id, 'source_unit_id' => $unit->id])
            ->call('create')
            ->assertHasFormErrors(['source_unit_id']);

        Livewire::test(CreateFuelEntry::class)
            ->fillForm([...$fill, 'unit_id' => $tank->id, 'source_unit_id' => $tank->id])
            ->call('create')
            ->assertHasFormErrors(['source_unit_id']);

        Livewire::test(CreateFuelEntry::class)
            ->fillForm([...$fill, 'unit_id' => $unit->id, 'source_unit_id' => $tank->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($tank->id, FuelEntry::query()->sole()->source_unit_id);
    }

    public function test_a_supervisor_can_fix_a_load_but_not_delete_it(): void
    {
        $entry = FuelEntry::factory()->create(['liters' => 40]);
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::test(EditFuelEntry::class, ['record' => $entry->getKey()])
            ->fillForm(['liters' => '45'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertActionHidden('delete');

        $this->assertSame('45.0', $entry->refresh()->liters);

        $this->actingAs($this->userWithRole(Permissions::ROLE_ADMIN));

        Livewire::test(EditFuelEntry::class, ['record' => $entry->getKey()])->assertActionVisible('delete');
    }

    public function test_the_list_shows_units_and_concepts(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));
        $unit = Unit::factory()->create(['name' => 'Agrale unico']);
        $withUnit = FuelEntry::factory()->create(['unit_id' => $unit->id]);
        $withConcept = FuelEntry::factory()->concept('Poda de plazas')->create();

        Livewire::test(ListFuelEntries::class)
            ->assertCanSeeTableRecords([$withUnit, $withConcept])
            ->assertSee('Agrale unico')
            ->assertSee('Poda de plazas')
            ->searchTable('Poda')
            ->assertCanSeeTableRecords([$withConcept])
            ->assertCanNotSeeTableRecords([$withUnit]);
    }

    public function test_the_default_period_is_the_current_month(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));
        $current = FuelEntry::factory()->create(['occurred_on' => '2026-09-10']);
        $old = FuelEntry::factory()->create(['occurred_on' => '2026-08-10']);

        Livewire::test(ListFuelEntries::class)
            ->assertCanSeeTableRecords([$current])
            ->assertCanNotSeeTableRecords([$old]);
    }

    public function test_tank_liters_are_not_counted_twice_in_the_summary(): void
    {
        $tank = $this->tank();
        $grader = Unit::factory()->create(['type' => UnitType::MotorGrader, 'internal_number' => 14]);
        $tractor = Unit::factory()->create(['type' => UnitType::Tractor, 'internal_number' => 12]);

        // 200 L bought and put in the tank; 194 L handed out from it; 50 L bought straight into a tractor.
        FuelEntry::factory()->create(['unit_id' => $tank->id, 'liters' => 200]);
        FuelEntry::factory()->create(['unit_id' => $grader->id, 'liters' => 194, 'source_unit_id' => $tank->id]);
        FuelEntry::factory()->create(['unit_id' => $tractor->id, 'liters' => 50]);
        FuelEntry::factory()->concept('Pasto calles')->create(['product' => FuelProduct::MixedPetrol, 'liters' => 13]);
        FuelEntry::factory()->create(['unit_id' => $tractor->id, 'product' => FuelProduct::Oil15W40, 'liters' => 3]);
        // Other month: ignored.
        FuelEntry::factory()->create(['occurred_on' => '2026-08-31', 'liters' => 999]);

        $summary = app(FuelSummary::class)->forMonth(now());

        $this->assertEquals(['purchased' => 250.0, 'from_tank' => 194.0, 'consumed' => 244.0], $summary['totals']['gasoil']);
        $this->assertEquals(['purchased' => 13.0, 'from_tank' => 0.0, 'consumed' => 13.0], $summary['totals']['nafta_mezcla']);
        $this->assertEquals(['purchased' => 3.0, 'from_tank' => 0.0, 'consumed' => 3.0], $summary['totals']['aceite_15w40']);
        $this->assertSame([FuelProduct::Diesel, FuelProduct::MixedPetrol, FuelProduct::Oil15W40], $summary['products']);

        $labels = array_column($summary['rows'], 'label');
        $this->assertStringContainsString('N° 12', $labels[0]);
        $this->assertStringContainsString('N° 14', $labels[1]);
        $this->assertStringContainsString('N° 27', $labels[2]);
        $this->assertSame('Pasto calles', $labels[3]);
        $this->assertEquals(50.0, $summary['rows'][0]['fuel_total']);
        $this->assertEquals(3.0, $summary['rows'][0]['liters']['aceite_15w40']);
    }

    public function test_months_list_starts_at_the_first_entry(): void
    {
        FuelEntry::factory()->create(['occurred_on' => '2026-07-15']);

        $months = array_map(fn (Carbon $month) => $month->format('Y-m'), app(FuelSummary::class)->months());

        $this->assertSame(['2026-09', '2026-08', '2026-07'], $months);
    }

    public function test_summary_page_renders_and_ignores_a_bad_month(): void
    {
        FuelEntry::factory()->create(['liters' => 80, 'product' => FuelProduct::Diesel]);
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));

        $this->get('/admin/combustibles-resumen')->assertOk()->assertSee('Comprado en estación')->assertSee('80,0');
        $this->get('/admin/combustibles-resumen?mes=basura')->assertOk()->assertSee('Comprado en estación');
        $this->get('/admin/combustibles-resumen?mes=2026-01')->assertOk()->assertSee('No hay cargas registradas');

        Livewire::test(FuelSummaryPage::class)->assertSet('month', '2026-09');
    }

    public function test_navigation_shows_the_summary_to_who_can_see_it(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        $this->get('/admin/reparaciones')->assertOk()->assertSee('Resumen mensual');
    }

    public function test_navigation_hides_the_summary_from_who_cannot(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_PLANNER));

        $this->get('/admin')->assertOk()->assertDontSee('Resumen mensual');
    }

    public function test_role_label_is_encargado_maestranza(): void
    {
        $this->assertSame('Encargado Maestranza', Permissions::roleLabels()[Permissions::ROLE_SUPERVISOR]);
        $this->assertInstanceOf(User::class, $this->userWithRole(Permissions::ROLE_SUPERVISOR));
    }
}
