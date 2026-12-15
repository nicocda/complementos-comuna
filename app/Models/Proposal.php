<?php

namespace App\Models;

use App\Enums\ActionStatus;
use App\Enums\ProposalArea;
use App\Enums\ProposalPriority;
use App\Enums\ProposalStatus;
use Database\Factories\ProposalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Mass assignment is intentionally closed: every write goes through
 * App\Services\ProposalWorkflow, which sets attributes explicitly.
 *
 * @property int $id
 * @property int $number
 * @property ProposalStatus $status
 * @property ProposalStatus|null $held_from
 * @property string $title
 * @property string $description
 * @property ProposalArea $area
 * @property string|null $location
 * @property string|null $origin
 * @property ProposalPriority $priority
 * @property int|null $responsible_id
 * @property Carbon|null $target_date
 * @property string|null $estimated_budget
 * @property int $created_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Proposal extends Model
{
    /** @use HasFactory<ProposalFactory> */
    use HasFactory;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => ProposalStatus::class,
            'held_from' => ProposalStatus::class,
            'area' => ProposalArea::class,
            'priority' => ProposalPriority::class,
            'responsible_id' => 'integer',
            'created_by' => 'integer',
            'target_date' => 'date',
            'estimated_budget' => 'decimal:2',
        ];
    }

    public function formattedNumber(): string
    {
        return str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Statuses reachable from the current one, including resuming a paused proposal.
     *
     * @return list<ProposalStatus>
     */
    public function nextStatuses(): array
    {
        $next = $this->status->allowedTransitions();

        if ($this->status === ProposalStatus::OnHold && $this->held_from !== null) {
            array_unshift($next, $this->held_from);
        }

        return $next;
    }

    public function isOverdue(): bool
    {
        return ! $this->status->isFinal()
            && $this->target_date !== null
            && $this->target_date->isBefore(today());
    }

    /**
     * Percentage of actions done, or null when there is no action plan yet.
     * Uses the counts from scopeWithProgress() when present.
     */
    public function progress(): ?int
    {
        $total = (int) ($this->getAttribute('actions_count') ?? $this->actions()->count());

        if ($total === 0) {
            return null;
        }

        $done = (int) ($this->getAttribute('done_actions_count')
            ?? $this->actions()->where('status', ActionStatus::Done)->count());

        return intdiv($done * 100, $total);
    }

    /**
     * @param  Builder<Proposal>  $query
     */
    public function scopeWithProgress(Builder $query): void
    {
        $query->withCount([
            'actions',
            'actions as done_actions_count' => fn (Builder $actions) => $actions->where('status', ActionStatus::Done),
        ]);
    }

    /**
     * Open proposals past their target date or with at least one late action.
     *
     * @param  Builder<Proposal>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereNotIn('status', ProposalStatus::finalCases())
            ->where(fn (Builder $query) => $query
                ->whereDate('target_date', '<', today())
                ->orWhereHas('actions', fn (Builder $actions) => $actions
                    ->where('status', '!=', ActionStatus::Done)
                    ->whereDate('due_date', '<', today())));
    }

    public function involves(User $user): bool
    {
        return $this->responsible_id === $user->id
            || $this->actions()->where('responsible_id', $user->id)->exists();
    }

    /**
     * Proposals the user leads or has an action in.
     *
     * @param  Builder<Proposal>  $query
     */
    public function scopeInvolving(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('responsible_id', $user->getKey())
            ->orWhereHas('actions', fn (Builder $actions) => $actions->where('responsible_id', $user->getKey())));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ProposalAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(ProposalAction::class);
    }

    /**
     * @return HasMany<ProposalEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(ProposalEntry::class);
    }

    /**
     * @return HasMany<ProposalEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ProposalEvent::class)->latest('created_at')->latest('id');
    }
}
