<?php

namespace App\Notifications;

use App\Filament\Pages\ChatPage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email for a direct message received while offline. The text is left out on purpose,
 * so private conversations do not end up in mailboxes.
 */
class NewChatMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly User $sender)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->sender->name} te escribió")
            ->greeting("Hola {$notifiable->name},")
            ->line("Tenés un mensaje nuevo de {$this->sender->name} en el sistema de gestión.")
            ->action('Leer mensaje', ChatPage::getUrl(['with' => $this->sender->id]))
            ->salutation('Sistema de gestión interna');
    }
}
