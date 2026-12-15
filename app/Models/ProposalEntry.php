<?php

namespace App\Models;

use App\Enums\EntryKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Logbook of a proposal: what was done, who was spoken to and what was decided.
 * Written only through App\Services\ProposalWorkflow.
 *
 * @property int $id
 * @property int $proposal_id
 * @property int $user_id
 * @property EntryKind $kind
 * @property Carbon $happened_on
 * @property string|null $contacts
 * @property string $detail
 * @property string|null $decision
 */
class ProposalEntry extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'proposal_id' => 'integer',
            'user_id' => 'integer',
            'kind' => EntryKind::class,
            'happened_on' => 'date',
        ];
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
