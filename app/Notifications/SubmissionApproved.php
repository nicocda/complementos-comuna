<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use App\Support\QrCode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubmissionApproved extends Notification implements ShouldQueue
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
        $submission = $this->submission;
        $number = $submission->formattedNumber();

        $mail = (new MailMessage)
            ->subject("Inscripción N° {$number} aprobada")
            ->greeting('Hola,')
            ->line("Tu inscripción N° {$number} ({$submission->formTitle()}) fue aprobada.")
            ->salutation('Comuna de Cañada Rosquín');

        if ($submission->definition()?->issuesPermit()) {
            $mail->line('Abrí tu oblea, imprimila y pegala en un lugar visible del vehículo. El código QR también va adjunto.')
                ->action('Ver mi oblea', $submission->permitUrl())
                ->attachData(QrCode::png($submission->permitUrl()), "oblea-{$number}.png", ['mime' => 'image/png']);
        }

        return $mail;
    }
}
