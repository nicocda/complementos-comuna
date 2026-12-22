<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Exceptions\InvalidSubmissionTransition;
use App\Models\FormSubmission;
use App\Models\User;
use App\Notifications\SubmissionApproved;
use App\Notifications\SubmissionRejected;
use App\PublicForms\PublicForm;
use App\Services\Concerns\CreatesWithNextNumber;
use App\Support\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * The only place where public form submissions are created or change status.
 */
class FormSubmissionWorkflow
{
    use CreatesWithNextNumber;

    public const FILES_DIRECTORY = 'form-submissions';

    /**
     * @param  array<string, string>  $data  already validated answers
     * @param  array<string, UploadedFile>  $uploads  already validated files
     */
    public function submit(PublicForm $form, array $data, array $uploads): FormSubmission
    {
        $files = [];

        try {
            foreach ($uploads as $field => $upload) {
                // Private disk, random name: the original name is only kept as a label.
                $path = $upload->store(self::FILES_DIRECTORY.'/'.$form->slug(), 'local');

                if ($path === false) {
                    throw new RuntimeException('Could not store the uploaded file.');
                }

                $files[$field] = ['path' => $path, 'name' => Str::limit($upload->getClientOriginalName(), 150, '')];
            }

            return $this->createWithNextNumber(FormSubmission::class, function (int $number) use ($form, $data, $files) {
                $unique = $form->uniqueValue($data);

                if ($unique !== null && $this->isTaken($form, $unique)) {
                    throw ValidationException::withMessages([
                        (string) $form->uniqueValueField() => 'Ya hay una inscripción en curso o aprobada con este dato. Si creés que es un error, acercate a la Comuna.',
                    ]);
                }

                $submission = new FormSubmission;
                $submission->forceFill([
                    'number' => $number,
                    'form' => $form->slug(),
                    'status' => SubmissionStatus::Pending,
                    'data' => $data,
                    'files' => $files,
                    'applicant_name' => $form->applicantName($data),
                    'applicant_email' => $data['email'],
                    'applicant_phone' => $data['phone'] ?? null,
                    'unique_value' => $unique,
                    'consented_at' => now(),
                    'token' => Str::random(40),
                ])->save();

                return $submission;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($files, 'path'));

            throw $e;
        }
    }

    public function approve(User $actor, FormSubmission $submission, ?string $notes = null): FormSubmission
    {
        $submission = $this->transition($actor, $submission, SubmissionStatus::Pending, [
            'status' => SubmissionStatus::Approved,
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
            'review_notes' => $this->nullableText($notes),
        ]);

        $this->emailApplicant($submission, new SubmissionApproved($submission));

        return $submission;
    }

    public function reject(User $actor, FormSubmission $submission, string $reason): FormSubmission
    {
        $reason = $this->nullableText($reason)
            ?? throw ValidationException::withMessages(['review_notes' => 'Indicá el motivo del rechazo.']);

        $submission = $this->transition($actor, $submission, SubmissionStatus::Pending, [
            'status' => SubmissionStatus::Rejected,
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
            'review_notes' => $reason,
        ]);

        $this->emailApplicant($submission, new SubmissionRejected($submission));

        return $submission;
    }

    public function revoke(User $actor, FormSubmission $submission, string $reason): FormSubmission
    {
        $reason = $this->nullableText($reason)
            ?? throw ValidationException::withMessages(['revoke_reason' => 'Indicá el motivo de la anulación.']);

        return $this->transition($actor, $submission, SubmissionStatus::Approved, [
            'status' => SubmissionStatus::Revoked,
            'revoked_by' => $actor->getKey(),
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ]);
    }

    public function resendApproval(User $actor, FormSubmission $submission): void
    {
        $this->authorize($actor);

        if ($submission->refresh()->status !== SubmissionStatus::Approved) {
            throw new InvalidSubmissionTransition('Solo se reenvía una inscripción aprobada.');
        }

        $this->emailApplicant($submission, new SubmissionApproved($submission));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(User $actor, FormSubmission $submission, SubmissionStatus $from, array $attributes): FormSubmission
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($submission, $from, $attributes) {
            /** @var FormSubmission $locked */
            $locked = FormSubmission::query()->lockForUpdate()->findOrFail($submission->getKey());

            if ($locked->status !== $from) {
                throw new InvalidSubmissionTransition("La inscripción ya está {$locked->status->getLabel()}.");
            }

            $locked->forceFill($attributes)->save();

            return $locked;
        });
    }

    private function emailApplicant(FormSubmission $submission, SubmissionApproved|SubmissionRejected $notification): void
    {
        Notification::route('mail', $submission->applicant_email)->notify($notification);
    }

    private function isTaken(PublicForm $form, string $value): bool
    {
        return FormSubmission::query()
            ->where('form', $form->slug())
            ->where('unique_value', $value)
            ->whereIn('status', [SubmissionStatus::Pending, SubmissionStatus::Approved])
            ->exists();
    }

    private function authorize(User $actor): void
    {
        if (! $actor->is_active || ! $actor->can(Permissions::FORMS_REVIEW)) {
            throw new AuthorizationException('No tenés permiso para realizar esta acción.');
        }
    }

    private function nullableText(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
