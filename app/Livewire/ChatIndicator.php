<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\Chat;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Lives in the top bar of every panel page: keeps the user "online" and shows unread messages.
 */
class ChatIndicator extends Component
{
    public function render(Chat $chat): View
    {
        $user = auth()->user();
        $unread = 0;

        if ($user instanceof User && $user->is_active) {
            $chat->touchPresence($user);
            $unread = $chat->unreadTotal($user);
        }

        return view('livewire.chat-indicator', ['unread' => $unread]);
    }
}
