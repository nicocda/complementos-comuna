<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Exceptions\InvalidSubmissionTransition;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\FormSubmissionWorkflow;
use App\Support\WhatsAppLink;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    public function getTitle(): string
    {
        return "Inscripción N° {$this->submission()->formattedNumber()}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Aprobar')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->authorize('decide')
                ->modalHeading('Aprobar inscripción')
                ->modalDescription('Revisá el certificado antes de aprobar. Se le envía un email a la persona.')
                ->schema([
                    Textarea::make('notes')->label('Observaciones internas (opcional)')->maxLength(2000),
                ])
                ->action(fn (array $data) => $this->run(
                    fn (FormSubmissionWorkflow $workflow, User $user) => $workflow->approve($user, $this->submission(), $data['notes'] ?? null),
                    'Inscripción aprobada',
                )),
            Action::make('reject')
                ->label('Rechazar')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->authorize('decide')
                ->modalHeading('Rechazar inscripción')
                ->schema([
                    Textarea::make('reason')->label('Motivo (se le envía a la persona)')->required()->maxLength(2000),
                ])
                ->action(fn (array $data) => $this->run(
                    fn (FormSubmissionWorkflow $workflow, User $user) => $workflow->reject($user, $this->submission(), $data['reason']),
                    'Inscripción rechazada',
                )),
            Action::make('permit')
                ->label('Ver oblea')
                ->icon(Heroicon::OutlinedQrCode)
                ->visible(fn () => $this->submission()->hasPermit())
                ->url(fn () => $this->submission()->permitUrl())
                ->openUrlInNewTab(),
            Action::make('whatsapp')
                ->label('Enviar por WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('gray')
                ->authorize('manageApproved')
                ->visible(fn () => $this->submission()->hasPermit() && $this->submission()->applicant_phone !== null)
                ->url(fn () => WhatsAppLink::forPermit($this->submission()))
                ->openUrlInNewTab(),
            Action::make('resend')
                ->label('Reenviar email')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->authorize('manageApproved')
                ->requiresConfirmation()
                ->action(fn () => $this->run(
                    function (FormSubmissionWorkflow $workflow, User $user) {
                        $workflow->resendApproval($user, $this->submission());

                        return $this->submission();
                    },
                    'Email enviado',
                )),
            Action::make('revoke')
                ->label('Anular')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->authorize('manageApproved')
                ->modalHeading('Anular inscripción aprobada')
                ->modalDescription('La oblea deja de ser válida: al escanearla aparece como anulada.')
                ->schema([
                    Textarea::make('reason')->label('Motivo')->required()->maxLength(2000),
                ])
                ->action(fn (array $data) => $this->run(
                    fn (FormSubmissionWorkflow $workflow, User $user) => $workflow->revoke($user, $this->submission(), $data['reason']),
                    'Inscripción anulada',
                )),
        ];
    }

    /**
     * Runs a workflow step and turns domain errors into user-facing notifications.
     *
     * @param  Closure(FormSubmissionWorkflow, User): FormSubmission  $step
     */
    private function run(Closure $step, string $successTitle): void
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            $this->record = $step(app(FormSubmissionWorkflow::class), $user);
        } catch (ValidationException|InvalidSubmissionTransition|AuthorizationException $e) {
            Notification::make()->title('No se pudo completar la acción')->body($e->getMessage())->danger()->send();

            throw new Halt;
        }

        Notification::make()->title($successTitle)->success()->send();

        // Reload: the detail was built for the previous status.
        $this->redirect(FormSubmissionResource::getUrl('view', ['record' => $this->record]));
    }

    private function submission(): FormSubmission
    {
        /** @var FormSubmission $record */
        $record = $this->getRecord();

        return $record;
    }
}
