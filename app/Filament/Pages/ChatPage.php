<?php

namespace App\Filament\Pages;

use App\Models\ChatMessage;
use App\Models\User;
use App\Services\Chat;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

class ChatPage extends Page
{
    private const PAGE_SIZE = 50;

    protected static ?string $slug = 'mensajes';

    protected static ?string $title = 'Mensajes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = -1;

    protected string $view = 'filament.pages.chat';

    /** Id of the person being written to; null is the general channel. */
    #[Url(as: 'with')]
    public ?int $with = null;

    public string $body = '';

    public int $limit = self::PAGE_SIZE;

    public function mount(): void
    {
        $this->markRead();
    }

    public function open(?int $userId): void
    {
        $this->with = $userId;
        $this->body = '';
        $this->limit = self::PAGE_SIZE;
        $this->resetValidation();
        $this->markRead();
        $this->dispatch('chat-scroll');
    }

    public function send(): void
    {
        $this->resetValidation();
        $other = $this->other();

        // The person in the address no longer exists: never fall back to the general channel.
        if ($this->with !== null && $other === null) {
            throw ValidationException::withMessages(['body' => 'Ese usuario ya no existe.']);
        }

        app(Chat::class)->send($this->user(), $other, $this->body);

        $this->body = '';
        $this->markRead();
        $this->dispatch('chat-scroll');
    }

    /**
     * Called every few seconds while the browser tab is visible.
     */
    public function refreshChat(): void
    {
        $this->markRead();
    }

    public function loadOlder(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    public function other(): ?User
    {
        if ($this->with === null || $this->with === $this->user()->id) {
            return null;
        }

        return User::query()->find($this->with);
    }

    /**
     * @return Collection<int, ChatMessage>
     */
    public function getMessages(): Collection
    {
        $other = $this->other();

        if ($this->with !== null && $other === null) {
            return new Collection;
        }

        return app(Chat::class)->messages($this->user(), $other, $this->limit);
    }

    /**
     * Online people first, then by name.
     *
     * @return Collection<int, User>
     */
    public function getContacts(): Collection
    {
        return app(Chat::class)->contacts($this->user())
            ->sortBy(fn (User $user) => ($user->isOnline() ? '0' : '1').mb_strtolower($user->name))
            ->values();
    }

    private function markRead(): void
    {
        $other = $this->other();

        if ($this->with === null || $other !== null) {
            app(Chat::class)->markRead($this->user(), $other);
        }
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
