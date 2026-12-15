<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\EntryKind;
use App\Enums\ProposalStatus;
use App\Exceptions\InvalidProposalTransition;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProposalWorkflow;
use App\Support\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProposalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private ProposalWorkflow $workflow;

    private User $planner;

    private User $superior;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->workflow = app(ProposalWorkflow::class);
        $this->planner = $this->userWithRole(Permissions::ROLE_PLANNER);
        $this->superior = $this->userWithRole(Permissions::ROLE_SUPERIOR);
    }

    public function test_full_lifecycle_is_recorded_in_the_history(): void
    {
        $proposal = $this->register();
        $this->assertSame(1, $proposal->number);
        $this->assertSame(ProposalStatus::Submitted, $proposal->status);

        $this->workflow->changeStatus($this->planner, $proposal, ProposalStatus::UnderReview);
        $this->workflow->changeStatus($this->superior, $proposal, ProposalStatus::Approved);
        $action = $this->workflow->addAction($this->planner, $proposal, ['description' => 'Pedir presupuestos']);
        $this->workflow->changeStatus($this->planner, $proposal, ProposalStatus::InProgress);
        $this->workflow->setActionStatus($this->planner, $action, ActionStatus::Done);
        $proposal = $this->workflow->changeStatus($this->planner, $proposal, ProposalStatus::Completed, 'Obra terminada');

        $this->assertSame(ProposalStatus::Completed, $proposal->status);
        $this->assertSame(100, $proposal->progress());
        $this->assertTrue($action->completed_on->isToday());
        $this->assertSame(7, $proposal->events()->count());
    }

    public function test_only_approvers_decide(): void
    {
        $proposal = Proposal::factory()->status(ProposalStatus::UnderReview)->create();

        $this->expectException(AuthorizationException::class);
        $this->workflow->changeStatus($this->planner, $proposal, ProposalStatus::Approved);
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $this->expectException(InvalidProposalTransition::class);
        $this->workflow->changeStatus($this->planner, $this->register(), ProposalStatus::InProgress);
    }

    public function test_paused_proposal_only_resumes_where_it_was(): void
    {
        $proposal = Proposal::factory()->status(ProposalStatus::UnderReview)->create();

        $paused = $this->workflow->changeStatus($this->planner, $proposal, ProposalStatus::OnHold, 'Falta presupuesto');
        $this->assertSame([ProposalStatus::UnderReview, ProposalStatus::Rejected], $paused->nextStatuses());

        $resumed = $this->workflow->changeStatus($this->planner, $paused, ProposalStatus::UnderReview);
        $this->assertNull($resumed->held_from);
    }

    public function test_rejection_needs_a_reason(): void
    {
        $this->expectException(ValidationException::class);
        $this->workflow->changeStatus($this->superior, $this->register(), ProposalStatus::Rejected, '  ');
    }

    public function test_cannot_complete_with_pending_actions(): void
    {
        $proposal = Proposal::factory()->status(ProposalStatus::InProgress)->create();
        $this->workflow->addAction($this->planner, $proposal, ['description' => 'Colocar luminarias']);

        $this->expectException(ValidationException::class);
        $this->workflow->changeStatus($this->planner, $proposal, ProposalStatus::Completed, 'Listo');
    }

    public function test_closed_proposals_cannot_be_changed(): void
    {
        $proposal = Proposal::factory()->status(ProposalStatus::Completed)->create();

        $this->expectException(InvalidProposalTransition::class);
        $this->workflow->addAction($this->planner, $proposal, ['description' => 'Tarde']);
    }

    public function test_action_owner_can_move_it_and_keep_the_logbook(): void
    {
        $owner = $this->userWithRole(Permissions::ROLE_SUPERIOR);
        $outsider = $this->userWithRole(Permissions::ROLE_DRIVER);
        $outsider->givePermissionTo(Permissions::PROPOSALS_VIEW);
        $proposal = Proposal::factory()->create();
        $action = $this->workflow->addAction($this->planner, $proposal, ['description' => 'Visitar el lugar', 'responsible_id' => $owner->id]);

        $this->workflow->setActionStatus($owner, $action, ActionStatus::InProgress);
        $entry = $this->workflow->addEntry($owner, $proposal, [
            'kind' => EntryKind::Conversation,
            'happened_on' => today()->toDateString(),
            'contacts' => 'Comisión vecinal',
            'detail' => 'Se recorrió la cuadra.',
            'decision' => 'Pedir dos presupuestos.',
        ]);

        $this->assertSame('Pedir dos presupuestos.', $entry->decision);
        $this->assertTrue($owner->can('update', $entry));
        $this->assertFalse($outsider->can('update', $entry));
        $this->assertFalse($outsider->can('addEntry', $proposal));

        $this->expectException(AuthorizationException::class);
        $this->workflow->setActionStatus($outsider, $action, ActionStatus::Done);
    }

    public function test_logbook_dates_cannot_be_in_the_future(): void
    {
        $this->expectException(ValidationException::class);
        $this->workflow->addEntry($this->planner, $this->register(), [
            'kind' => EntryKind::Note,
            'happened_on' => today()->addDay()->toDateString(),
            'detail' => 'Algo',
        ]);
    }

    public function test_responsible_must_have_access_to_proposals(): void
    {
        $driver = $this->userWithRole(Permissions::ROLE_DRIVER);

        $this->expectException(ValidationException::class);
        $this->register(['responsible_id' => $driver->id]);
    }

    public function test_editing_names_the_changed_fields(): void
    {
        $proposal = $this->register();

        $this->workflow->update($this->planner, $proposal, [...$this->data(), 'priority' => 'alta']);

        $this->assertSame('Se actualizó: prioridad.', $proposal->events()->first()->comment);
    }

    public function test_overdue_covers_late_proposals_and_late_actions(): void
    {
        $late = Proposal::factory()->create(['target_date' => today()->subDay()]);
        $lateAction = Proposal::factory()->create();
        $this->workflow->addAction($this->planner, $lateAction, ['description' => 'Atrasada', 'due_date' => today()->subDay()]);
        Proposal::factory()->status(ProposalStatus::Completed)->create(['target_date' => today()->subDay()]);
        Proposal::factory()->create(['target_date' => today()]);

        $this->assertEqualsCanonicalizing(
            [$late->id, $lateAction->id],
            Proposal::query()->overdue()->pluck('id')->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function register(array $overrides = []): Proposal
    {
        return $this->workflow->register($this->planner, [...$this->data(), ...$overrides]);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return [
            'title' => 'Iluminar la plaza',
            'description' => 'Colocar luminarias LED en la plaza central.',
            'area' => 'obras',
            'priority' => 'media',
        ];
    }
}
