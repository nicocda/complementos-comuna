<?php

namespace App\Services;

use App\Enums\ActionStatus;
use App\Enums\EntryKind;
use App\Enums\ProposalArea;
use App\Enums\ProposalPriority;
use App\Enums\ProposalStatus;
use App\Exceptions\InvalidProposalTransition;
use App\Models\Proposal;
use App\Models\ProposalAction;
use App\Models\ProposalEntry;
use App\Models\User;
use App\Services\Concerns\CreatesWithNextNumber;
use App\Support\Permissions;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place where proposals and their actions are written.
 *
 * Every step checks the actor's permission and the current status,
 * and leaves a trace in the proposal history.
 */
class ProposalWorkflow
{
    use CreatesWithNextNumber;

    /** Fields whose changes are named in the history. */
    private const FIELD_LABELS = [
        'title' => 'título',
        'description' => 'descripción',
        'area' => 'área',
        'location' => 'lugar',
        'origin' => 'origen',
        'priority' => 'prioridad',
        'responsible_id' => 'responsable',
        'target_date' => 'fecha objetivo',
        'estimated_budget' => 'presupuesto estimado',
    ];

    /**
     * Permission needed to move a proposal to the given status.
     * Approving and rejecting are decisions; resuming an already approved proposal is not.
     */
    public static function permissionFor(Proposal $proposal, ProposalStatus $target): string
    {
        $decides = $target === ProposalStatus::Rejected
            || ($target === ProposalStatus::Approved && $proposal->status === ProposalStatus::UnderReview);

        return $decides ? Permissions::PROPOSALS_APPROVE : Permissions::PROPOSALS_MANAGE;
    }

    public static function requiresComment(ProposalStatus $target): bool
    {
        return in_array($target, [ProposalStatus::Rejected, ProposalStatus::OnHold, ProposalStatus::Completed], true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(User $actor, array $data): Proposal
    {
        $this->authorize($actor, Permissions::PROPOSALS_CREATE);

        $attributes = $this->attributes($data, null);

        return $this->createWithNextNumber(Proposal::class, function (int $number) use ($actor, $attributes) {
            $proposal = new Proposal;
            $proposal->forceFill([
                ...$attributes,
                'number' => $number,
                'status' => ProposalStatus::Submitted,
                'created_by' => $actor->getKey(),
            ])->save();

            $this->recordEvent($proposal, $actor, null, ProposalStatus::Submitted, null);

            return $proposal;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Proposal $proposal, array $data): Proposal
    {
        $this->authorize($actor, Permissions::PROPOSALS_MANAGE);

        return $this->withOpenProposal($proposal->id, function (Proposal $locked) use ($actor, $data) {
            $locked->forceFill($this->attributes($data, $locked));
            $changed = array_values(array_intersect_key(self::FIELD_LABELS, $locked->getDirty()));
            $locked->save();

            if ($changed !== []) {
                $this->note($locked, $actor, 'Se actualizó: '.implode(', ', $changed).'.');
            }

            return $locked;
        });
    }

    public function changeStatus(User $actor, Proposal $proposal, ProposalStatus $target, ?string $comment = null): Proposal
    {
        $comment = $this->nullableText($comment);

        return DB::transaction(function () use ($actor, $proposal, $target, $comment) {
            $locked = $this->lock($proposal->id);
            $from = $locked->status;

            $this->authorize($actor, self::permissionFor($locked, $target));

            if (! in_array($target, $locked->nextStatuses(), true)) {
                throw InvalidProposalTransition::between($from, $target);
            }

            if ($comment === null && self::requiresComment($target)) {
                throw ValidationException::withMessages(['comment' => 'Agregá un comentario que explique el cambio.']);
            }

            if ($target === ProposalStatus::Completed && $locked->actions()->where('status', '!=', ActionStatus::Done)->exists()) {
                throw ValidationException::withMessages(['status' => 'Quedan acciones sin terminar. Marcalas como hechas o eliminalas.']);
            }

            $locked->held_from = $target === ProposalStatus::OnHold ? $from : null;
            $locked->status = $target;
            $locked->save();

            $this->recordEvent($locked, $actor, $from, $target, $comment);

            return $locked;
        });
    }

    /**
     * Logbook entries are also allowed on closed proposals (e.g. later follow-up talks).
     *
     * @param  array<string, mixed>  $data
     */
    public function addEntry(User $actor, Proposal $proposal, array $data): ProposalEntry
    {
        if (! $actor->is_active || ! $actor->can('addEntry', $proposal)) {
            throw new AuthorizationException('No tenés permiso para realizar esta acción.');
        }

        $entry = new ProposalEntry;
        $entry->forceFill([
            ...$this->entryAttributes($data),
            'proposal_id' => $proposal->id,
            'user_id' => $actor->id,
        ])->save();

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(User $actor, ProposalEntry $entry, array $data): ProposalEntry
    {
        if (! $actor->is_active || ! $actor->can('update', $entry)) {
            throw new AuthorizationException('No tenés permiso para realizar esta acción.');
        }

        $entry->forceFill($this->entryAttributes($data))->save();

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addAction(User $actor, Proposal $proposal, array $data): ProposalAction
    {
        $this->authorize($actor, Permissions::PROPOSALS_MANAGE);

        return $this->withOpenProposal($proposal->id, function (Proposal $locked) use ($actor, $data) {
            $action = new ProposalAction;
            $action->forceFill([
                ...$this->actionAttributes($data, null),
                'proposal_id' => $locked->id,
                'status' => ActionStatus::Pending,
            ])->save();

            $this->note($locked, $actor, "Nueva acción: {$action->description}");

            return $action;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAction(User $actor, ProposalAction $action, array $data): ProposalAction
    {
        $this->authorize($actor, Permissions::PROPOSALS_MANAGE);

        return $this->withOpenProposal($action->proposal_id, function (Proposal $locked) use ($actor, $action, $data) {
            $action->forceFill($this->actionAttributes($data, $action));
            $changed = $action->isDirty();
            $action->save();

            if ($changed) {
                $this->note($locked, $actor, "Acción modificada: {$action->description}");
            }

            return $action;
        });
    }

    /**
     * Managers can move any action; other users only the ones assigned to them.
     */
    public function setActionStatus(User $actor, ProposalAction $action, ActionStatus $status): ProposalAction
    {
        $this->authorize($actor, Permissions::PROPOSALS_VIEW);

        if ($action->responsible_id !== $actor->id) {
            $this->authorize($actor, Permissions::PROPOSALS_MANAGE);
        }

        return $this->withOpenProposal($action->proposal_id, function (Proposal $locked) use ($actor, $action, $status) {
            if ($action->status === $status) {
                return $action;
            }

            $action->forceFill([
                'status' => $status,
                'completed_on' => $status === ActionStatus::Done ? today() : null,
            ])->save();

            $this->note($locked, $actor, "Acción \"{$action->description}\": {$status->getLabel()}");

            return $action;
        });
    }

    public function deleteAction(User $actor, ProposalAction $action): void
    {
        $this->authorize($actor, Permissions::PROPOSALS_MANAGE);

        $this->withOpenProposal($action->proposal_id, function (Proposal $locked) use ($actor, $action) {
            $action->delete();
            $this->note($locked, $actor, "Acción eliminada: {$action->description}");

            return $action;
        });
    }

    /**
     * Runs a write while holding the proposal row, refusing closed proposals.
     *
     * @template TResult
     *
     * @param  Closure(Proposal): TResult  $write
     * @return TResult
     */
    private function withOpenProposal(int $proposalId, Closure $write): mixed
    {
        return DB::transaction(function () use ($proposalId, $write) {
            $locked = $this->lock($proposalId);

            if ($locked->status->isFinal()) {
                throw new InvalidProposalTransition('La propuesta está cerrada y ya no se puede modificar.');
            }

            return $write($locked);
        });
    }

    private function lock(int $proposalId): Proposal
    {
        return Proposal::query()->lockForUpdate()->findOrFail($proposalId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Proposal $current): array
    {
        $area = $data['area'];
        $priority = $data['priority'];
        $budget = $data['estimated_budget'] ?? null;

        if ($budget !== null && $budget !== '' && (! is_numeric($budget) || (float) $budget < 0)) {
            throw ValidationException::withMessages(['estimated_budget' => 'El importe debe ser un número positivo.']);
        }

        return [
            'title' => $this->nullableText($data['title'] ?? null)
                ?? throw ValidationException::withMessages(['title' => 'Indicá un título.']),
            'description' => $this->nullableText($data['description'] ?? null)
                ?? throw ValidationException::withMessages(['description' => 'Describí la propuesta.']),
            'area' => $area instanceof ProposalArea ? $area : ProposalArea::from($area),
            'location' => $this->nullableText($data['location'] ?? null),
            'origin' => $this->nullableText($data['origin'] ?? null),
            'priority' => $priority instanceof ProposalPriority ? $priority : ProposalPriority::from($priority),
            'responsible_id' => $this->responsibleId($data['responsible_id'] ?? null, $current?->responsible_id),
            'target_date' => $this->nullableDate($data['target_date'] ?? null),
            'estimated_budget' => $budget === null || $budget === '' ? null : number_format((float) $budget, 2, '.', ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function actionAttributes(array $data, ?ProposalAction $current): array
    {
        return [
            'description' => $this->nullableText($data['description'] ?? null)
                ?? throw ValidationException::withMessages(['description' => 'Describí la acción.']),
            'responsible_id' => $this->responsibleId($data['responsible_id'] ?? null, $current?->responsible_id),
            'due_date' => $this->nullableDate($data['due_date'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function entryAttributes(array $data): array
    {
        $kind = $data['kind'];
        $happenedOn = $this->nullableDate($data['happened_on'] ?? null)
            ?? throw ValidationException::withMessages(['happened_on' => 'Indicá la fecha.']);

        if ($happenedOn->isAfter(today())) {
            throw ValidationException::withMessages(['happened_on' => 'La fecha no puede ser futura.']);
        }

        return [
            'kind' => $kind instanceof EntryKind ? $kind : EntryKind::from($kind),
            'happened_on' => $happenedOn,
            'contacts' => $this->nullableText($data['contacts'] ?? null),
            'detail' => $this->nullableText($data['detail'] ?? null)
                ?? throw ValidationException::withMessages(['detail' => 'Contá qué pasó.']),
            'decision' => $this->nullableText($data['decision'] ?? null),
        ];
    }

    /**
     * A new responsible must be an active user who can see proposals; an unchanged one is kept.
     */
    private function responsibleId(mixed $id, ?int $currentId): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }

        if ((int) $id === $currentId) {
            return $currentId;
        }

        $user = User::query()->find((int) $id);

        if ($user === null || ! $user->is_active || ! $user->can(Permissions::PROPOSALS_VIEW)) {
            throw ValidationException::withMessages(['responsible_id' => 'El responsable debe ser un usuario activo con acceso a Propuestas.']);
        }

        return $user->id;
    }

    private function note(Proposal $proposal, User $actor, string $comment): void
    {
        $this->recordEvent($proposal, $actor, $proposal->status, $proposal->status, $comment);
    }

    private function recordEvent(Proposal $proposal, User $actor, ?ProposalStatus $from, ProposalStatus $to, ?string $comment): void
    {
        $proposal->events()->make()->forceFill([
            'user_id' => $actor->id,
            'from_status' => $from,
            'to_status' => $to,
            'comment' => $comment,
            'created_at' => now(),
        ])->save();
    }

    private function authorize(User $actor, string $permission): void
    {
        if (! $actor->is_active || ! $actor->can($permission)) {
            throw new AuthorizationException('No tenés permiso para realizar esta acción.');
        }
    }

    private function nullableDate(mixed $value): ?Carbon
    {
        return $value === null || $value === '' ? null : Carbon::parse($value)->startOfDay();
    }

    private function nullableText(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
