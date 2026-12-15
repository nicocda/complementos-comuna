<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\User;
use App\Notifications\NewChatMessage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Every chat read and write. A conversation is identified by the other person,
 * or by null for the general channel, and is always scoped to the given user,
 * so nobody can reach a conversation they are not part of.
 */
class Chat
{
    public const MAX_LENGTH = 2000;

    public const MESSAGES_PER_MINUTE = 30;

    /**
     * Records that the user has the panel open. Skips model events so "updated_at" is untouched.
     */
    public function touchPresence(User $user): void
    {
        User::query()->whereKey($user->id)->toBase()->update(['last_seen_at' => now()]);
    }

    /**
     * People the user can write to.
     *
     * @return Collection<int, User>
     */
    public function contacts(User $user): Collection
    {
        return User::query()
            ->whereKeyNot($user->id)
            ->where('is_active', true)
            ->whereHas('roles')
            ->orderBy('name')
            ->get();
    }

    public function send(User $sender, ?User $recipient, string $body): ChatMessage
    {
        $this->ensureCanChat($sender);

        if ($recipient !== null && ($recipient->is($sender) || ! $this->canChat($recipient))) {
            throw ValidationException::withMessages(['body' => 'Ese usuario ya no puede recibir mensajes.']);
        }

        $body = trim($body);

        if ($body === '') {
            throw ValidationException::withMessages(['body' => 'Escribí un mensaje.']);
        }

        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw ValidationException::withMessages(['body' => 'El mensaje no puede superar los '.self::MAX_LENGTH.' caracteres.']);
        }

        if (! RateLimiter::attempt("chat:{$sender->id}", self::MESSAGES_PER_MINUTE, fn () => true)) {
            throw ValidationException::withMessages(['body' => 'Estás enviando demasiados mensajes. Esperá un momento.']);
        }

        // Only the first unread message from this person sends an email, to avoid flooding the inbox.
        $notify = $recipient !== null
            && ! $recipient->isOnline()
            && ! $this->conversation($recipient, $sender)->where('recipient_id', $recipient->id)->whereNull('read_at')->exists();

        $message = new ChatMessage;
        $message->forceFill([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient?->id,
            'body' => $body,
            'created_at' => now(),
        ])->save();

        if ($notify) {
            $recipient->notify(new NewChatMessage($sender));
        }

        return $message;
    }

    /**
     * Latest messages of a conversation, oldest first.
     *
     * @return Collection<int, ChatMessage>
     */
    public function messages(User $user, ?User $other, int $limit): Collection
    {
        $this->ensureCanChat($user);

        return $this->conversation($user, $other)
            ->with('sender')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public function markRead(User $user, ?User $other): void
    {
        $this->ensureCanChat($user);

        if ($other !== null) {
            ChatMessage::query()
                ->where('sender_id', $other->id)
                ->where('recipient_id', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return;
        }

        $last = (int) ChatMessage::query()->whereNull('recipient_id')->max('id');

        if ($last > $user->chat_general_read_id) {
            User::query()->whereKey($user->id)->toBase()->update(['chat_general_read_id' => $last]);
            $user->chat_general_read_id = $last;
        }
    }

    /**
     * Unread direct messages, keyed by sender id.
     *
     * @return array<int, int>
     */
    public function unreadBySender(User $user): array
    {
        return ChatMessage::query()
            ->where('recipient_id', $user->id)
            ->whereNull('read_at')
            ->selectRaw('sender_id, count(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'sender_id')
            ->map(fn (mixed $total) => (int) $total)
            ->all();
    }

    public function unreadInGeneral(User $user): int
    {
        return ChatMessage::query()
            ->whereNull('recipient_id')
            ->where('id', '>', $user->chat_general_read_id)
            ->where('sender_id', '!=', $user->id)
            ->count();
    }

    public function unreadTotal(User $user): int
    {
        return array_sum($this->unreadBySender($user)) + $this->unreadInGeneral($user);
    }

    /**
     * @return Builder<ChatMessage>
     */
    private function conversation(User $user, ?User $other): Builder
    {
        if ($other === null) {
            return ChatMessage::query()->whereNull('recipient_id');
        }

        return ChatMessage::query()->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where('sender_id', $user->id)->where('recipient_id', $other->id))
            ->orWhere(fn (Builder $query) => $query->where('sender_id', $other->id)->where('recipient_id', $user->id)));
    }

    private function canChat(User $user): bool
    {
        return $user->is_active && $user->roles()->exists();
    }

    private function ensureCanChat(User $user): void
    {
        if (! $this->canChat($user)) {
            throw new AuthorizationException('No tenés acceso al chat.');
        }
    }
}
