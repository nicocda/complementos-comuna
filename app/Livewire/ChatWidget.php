<?php

namespace App\Livewire;

use App\Livewire\Concerns\HandlesConversation;
use App\Models\User;
use App\Services\Chat;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Component;

/**
 * Floating chat window on every panel page. It also keeps the user "online".
 * What is open is kept in the session, so it survives moving between pages.
 */
class ChatWidget extends Component
{
    use HandlesConversation {
        open as private openConversation;
    }

    /** Only keeps presence, without drawing anything: the "Mensajes" page already is a chat. */
    #[Locked]
    public bool $headless = false;

    #[Session]
    public bool $isOpen = false;

    /** False shows the list of conversations. */
    #[Session]
    public bool $inConversation = false;

    #[Session]
    public ?int $with = null;

    public function toggle(): void
    {
        $this->isOpen = ! $this->isOpen;
        $this->dispatch('chat-scroll');
    }

    public function open(?int $userId): void
    {
        $this->inConversation = true;
        $this->openConversation($userId);
    }

    public function showList(): void
    {
        $this->inConversation = false;
        $this->body = '';
        $this->resetValidation();
    }

    public function refreshChat(): void
    {
        // A minimized window or the list of conversations has not shown any message.
        if ($this->isOpen && $this->inConversation) {
            $this->markRead();
        }
    }

    public function render(Chat $chat): View
    {
        $user = auth()->user();
        $canChat = $user instanceof User && $user->is_active && $user->roles()->exists();

        if ($canChat) {
            $chat->touchPresence($user);
        }

        return view('livewire.chat-widget', [
            'visible' => $canChat && ! $this->headless,
            'unread' => $canChat ? $chat->unreadTotal($user) : 0,
        ]);
    }
}
