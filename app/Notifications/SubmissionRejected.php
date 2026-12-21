<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubmissionRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly FormSubmission $submission)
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

    public function toMail(object $notifiable): MailMessage
    {
        $number = $this->submission->formattedNumber();

        return (new MailMessage)
            ->subject("Inscripción N° {$number}: no fue aprobada")
            ->greeting('Hola,')
            ->line("Revisamos tu inscripción N° {$number} ({$this->submission->formTitle()}) y no pudo aprobarse.")
            ->line("Motivo: {$this->submission->review_notes}")
            ->line('Podés volver a inscribirte con los datos corregidos o acercarte a la Comuna.')
            ->salutation('Comuna de Cañada Rosquín');
    }
}
