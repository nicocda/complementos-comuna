<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit trail of a proposal: status changes and edits.
 *
 * @property int $id
 * @property int $proposal_id
 * @property int|null $user_id
 * @property ProposalStatus|null $from_status
 * @property ProposalStatus $to_status
 * @property string|null $comment
 * @property Carbon $created_at
 */
class ProposalEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'from_status' => ProposalStatus::class,
            'to_status' => ProposalStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
