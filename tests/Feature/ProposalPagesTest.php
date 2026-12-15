<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\EntryKind;
use App\Enums\ProposalStatus;
use App\Filament\Resources\Proposals\Pages\CreateProposal;
use App\Filament\Resources\Proposals\Pages\EditProposal;
use App\Filament\Resources\Proposals\Pages\ListProposals;
use App\Filament\Resources\Proposals\Pages\ViewProposal;
use App\Filament\Resources\Proposals\RelationManagers\ActionsRelationManager;
use App\Filament\Resources\Proposals\RelationManagers\EntriesRelationManager;
use App\Filament\Widgets\ProposalOverview;
use App\Models\Proposal;
use App\Models\ProposalAction;
use App\Models\ProposalEntry;
use App\Services\ProposalWorkflow;
use App\Support\Permissions;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProposalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_pages_respect_permissions(): void
    {
        $proposal = Proposal::factory()->create();
        [$driver] = $this->driverUser();

        $this->actingAs($driver)->get('/admin/propuestas')->assertForbidden();
        $this->actingAs($driver)->get("/admin/propuestas/{$proposal->id}")->assertForbidden();

        $viewer = $this->userWithRole(Permissions::ROLE_SUPERIOR);
        $this->actingAs($viewer)->get('/admin/propuestas')->assertOk();
        $this->actingAs($viewer)->get("/admin/propuestas/{$proposal->id}")->assertOk()->assertSee($proposal->title);
        $this->actingAs($viewer)->get("/admin/propuestas/{$proposal->id}/edit")->assertForbidden();
    }

    public function test_create_and_edit_from_the_forms(): void
    {
        $this->actingAs($this->userWithRole(Permissions::ROLE_PLANNER));

        Livewire::test(CreateProposal::class)
            ->fillForm([
                'title' => 'Iluminar la plaza',
                'description' => 'Luminarias LED.',
                'area' => 'obras',
                'priority' => 'alta',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $proposal = Proposal::query()->sole();

        Livewire::test(EditProposal::class, ['record' => $proposal->id])
            ->fillForm(['location' => 'Barrio Centro'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Barrio Centro', $proposal->fresh()->location);
    }

    public function test_list_separates_open_and_closed(): void
    {
        $open = Proposal::factory()->create();
        $closed = Proposal::factory()->status(ProposalStatus::Rejected)->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_PLANNER));

        Livewire::test(ListProposals::class)
            ->assertCanSeeTableRecords([$open])
            ->assertCanNotSeeTableRecords([$closed])
            ->set('activeTab', 'closed')
            ->assertCanSeeTableRecords([$closed])
            ->set('activeTab', 'all')
            ->filterTable('overdue')
            ->assertCanNotSeeTableRecords([$open, $closed])
            ->removeTableFilters()
            ->filterTable('mine')
            ->assertCanNotSeeTableRecords([$open, $closed]);
    }

    public function test_status_changes_from_the_view_page(): void
    {
        $proposal = Proposal::factory()->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_PLANNER));

        Livewire::test(ViewProposal::class, ['record' => $proposal->id])
            ->callAction('changeStatus', data: ['status' => ProposalStatus::UnderReview->value])
            ->assertHasNoActionErrors();

        $this->assertSame(ProposalStatus::UnderReview, $proposal->fresh()->status);

        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));

        Livewire::test(ViewProposal::class, ['record' => $proposal->id])
            ->callAction('changeStatus', data: ['status' => ProposalStatus::Rejected->value, 'comment' => ''])
            ->assertHasActionErrors(['comment' => 'required']);
    }

    public function test_logbook_and_actions_are_managed_on_the_view_page(): void
    {
        $proposal = Proposal::factory()->create();
        $planner = $this->userWithRole(Permissions::ROLE_PLANNER);
        $this->actingAs($planner);
        $owner = ['ownerRecord' => $proposal, 'pageClass' => ViewProposal::class];

        Livewire::test(EntriesRelationManager::class, $owner)
            ->callAction(TestAction::make('create')->table(), data: [
                'kind' => EntryKind::Decision->value,
                'happened_on' => today()->toDateString(),
                'contacts' => 'Presidencia comunal',
                'detail' => 'Reunión de gabinete.',
                'decision' => 'Se avanza.',
            ])
            ->assertHasNoActionErrors()
            ->assertSee('Presidencia comunal')
            ->callAction(TestAction::make('edit')->table(ProposalEntry::query()->sole()), data: ['decision' => 'Se posterga.'])
            ->assertHasNoActionErrors();

        $this->assertSame('Se posterga.', ProposalEntry::query()->sole()->decision);

        $actions = Livewire::test(ActionsRelationManager::class, $owner)
            ->callAction(TestAction::make('create')->table(), data: [
                'description' => 'Pedir presupuestos',
                'responsible_id' => $planner->id,
            ])
            ->assertHasNoActionErrors();

        $action = ProposalAction::query()->sole();

        $actions->callAction(TestAction::make('setStatus')->table($action), data: ['status' => ActionStatus::Done->value])
            ->assertHasNoActionErrors();
        $this->assertSame(ActionStatus::Done, $action->fresh()->status);

        $actions->callAction(TestAction::make('edit')->table($action), data: ['description' => 'Pedir tres presupuestos'])
            ->assertHasNoActionErrors();
        $this->assertSame('Pedir tres presupuestos', $action->fresh()->description);

        $actions->callAction(TestAction::make('delete')->table($action));
        $this->assertSame(0, ProposalAction::query()->count());
    }

    public function test_viewers_cannot_write(): void
    {
        $proposal = Proposal::factory()->create();
        $viewer = $this->userWithRole(Permissions::ROLE_DRIVER);
        $viewer->givePermissionTo(Permissions::PROPOSALS_VIEW);
        $this->actingAs($viewer);
        $owner = ['ownerRecord' => $proposal, 'pageClass' => ViewProposal::class];

        Livewire::test(ViewProposal::class, ['record' => $proposal->id])->assertActionHidden('changeStatus');
        Livewire::test(EntriesRelationManager::class, $owner)->assertActionHidden(TestAction::make('create')->table());
        Livewire::test(ActionsRelationManager::class, $owner)->assertActionHidden(TestAction::make('create')->table());
    }

    public function test_assignee_can_move_own_action_but_not_edit_it(): void
    {
        $proposal = Proposal::factory()->create();
        $assignee = $this->userWithRole(Permissions::ROLE_SUPERIOR);
        $action = app(ProposalWorkflow::class)->addAction(
            $this->userWithRole(Permissions::ROLE_PLANNER),
            $proposal,
            ['description' => 'Visitar el lugar', 'responsible_id' => $assignee->id],
        );
        $this->actingAs($assignee);
        $owner = ['ownerRecord' => $proposal, 'pageClass' => ViewProposal::class];

        Livewire::test(EntriesRelationManager::class, $owner)->assertActionVisible(TestAction::make('create')->table());
        Livewire::test(ActionsRelationManager::class, $owner)
            ->assertActionHidden(TestAction::make('edit')->table($action))
            ->assertActionHidden(TestAction::make('delete')->table($action))
            ->callAction(TestAction::make('setStatus')->table($action), data: ['status' => ActionStatus::InProgress->value])
            ->assertHasNoActionErrors();

        $this->assertSame(ActionStatus::InProgress, $action->fresh()->status);
    }

    public function test_board_shows_each_proposal_in_its_status_column(): void
    {
        Proposal::factory()->create(['title' => 'Idea nueva']);
        Proposal::factory()->status(ProposalStatus::Approved)->create(['title' => 'Obra aprobada']);
        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));

        $this->get('/admin/propuestas/tablero')
            ->assertOk()
            ->assertSeeInOrder(['Presentada', 'Idea nueva', 'En evaluación', 'Aprobada', 'Obra aprobada', 'En ejecución']);

        [$driver] = $this->driverUser();
        $this->actingAs($driver)->get('/admin/propuestas/tablero')->assertForbidden();
    }

    public function test_list_can_be_grouped_by_area(): void
    {
        $proposal = Proposal::factory()->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_PLANNER));

        Livewire::test(ListProposals::class)
            ->set('tableGrouping', 'area')
            ->assertCanSeeTableRecords([$proposal])
            ->assertSee('Obras públicas');
    }

    public function test_dashboard_shows_proposal_counts(): void
    {
        Proposal::factory()->create();
        $this->actingAs($this->userWithRole(Permissions::ROLE_PLANNER));

        Livewire::test(ProposalOverview::class)
            ->assertSee('Por decidir')
            ->assertSee('Mis acciones pendientes');

        $this->get('/admin')->assertOk();
    }
}
