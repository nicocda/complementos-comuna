<?php

namespace Tests\Feature;

use App\Enums\RepairStatus;
use App\Filament\Resources\RepairRequests\RepairRequestResource;
use App\Filament\Widgets\RepairOverview;
use App\Models\RepairRequest;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_supervisor_sees_counts_and_yearly_cost(): void
    {
        RepairRequest::factory()->create();
        RepairRequest::factory()->status(RepairStatus::PendingApproval)->create();
        RepairRequest::factory()->status(RepairStatus::Completed)->create(['final_cost' => 1500, 'completed_on' => today()]);

        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERVISOR));

        Livewire::test(RepairOverview::class)
            ->assertSee('Esperando informe')
            ->assertSee('Pendientes de aprobación')
            ->assertSee('Costo de reparaciones');

    }

    public function test_supervisor_lands_on_repair_requests_and_has_no_overview_or_proposals(): void
    {
        $supervisor = $this->userWithRole(Permissions::ROLE_SUPERVISOR);
        $this->actingAs($supervisor);

        $this->get('/admin')->assertRedirect(RepairRequestResource::getUrl('index'));

        $this->get('/admin/reparaciones')
            ->assertOk()
            ->assertSee('Flota')
            ->assertSee('Combustibles')
            ->assertDontSee('Escritorio')
            ->assertDontSee('Propuestas');
        $this->get('/admin/propuestas')->assertForbidden();
        $this->get('/admin/usuarios')->assertForbidden();
    }

    public function test_roles_that_look_beyond_repairs_keep_the_overview(): void
    {
        foreach ([Permissions::ROLE_ADMIN, Permissions::ROLE_SUPERIOR, Permissions::ROLE_PLANNER] as $role) {
            $this->actingAs($this->userWithRole($role))->get('/admin')->assertOk();
        }
    }

    public function test_driver_does_not_see_costs(): void
    {
        [$user, $driver] = $this->driverUser();
        RepairRequest::factory()->create(['driver_id' => $driver->getKey()]);

        $this->actingAs($user);

        Livewire::test(RepairOverview::class)
            ->assertSee('Esperando informe')
            ->assertDontSee('Costo de reparaciones');
    }
}
