<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A direct message, or a general channel one when there is no recipient.
 * Written only through App\Services\Chat.
 *
 * @property int $id
 * @property int $sender_id
 * @property int|null $recipient_id
 * @property string $body
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class ChatMessage extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'sender_id' => 'integer',
            'recipient_id' => 'integer',
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
