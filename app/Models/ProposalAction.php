<?php

namespace App\Models;

use App\Enums\ActionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A planned step of a proposal. Written only through App\Services\ProposalWorkflow.
 *
 * @property int $id
 * @property int $proposal_id
 * @property string $description
 * @property int|null $responsible_id
 * @property Carbon|null $due_date
 * @property ActionStatus $status
 * @property Carbon|null $completed_on
 */
class ProposalAction extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'proposal_id' => 'integer',
            'responsible_id' => 'integer',
            'status' => ActionStatus::class,
            'due_date' => 'date',
            'completed_on' => 'date',
        ];
    }

    public function isOverdue(): bool
    {
        return $this->status !== ActionStatus::Done
            && $this->due_date !== null
            && $this->due_date->isBefore(today());
    }

    /**
     * @return BelongsTo<Proposal, $this>
     */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }
}
