<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\PublicForms\FormRegistry;
use App\PublicForms\PublicForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An answer to a public form. Mass assignment is closed: every write goes
 * through App\Services\FormSubmissionWorkflow.
 *
 * @property int $id
 * @property int $number
 * @property string $form
 * @property SubmissionStatus $status
 * @property array<string, string> $data
 * @property array<string, array{path: string, name: string}> $files
 * @property string $applicant_name
 * @property string $applicant_email
 * @property string|null $applicant_phone
 * @property string|null $unique_value
 * @property Carbon $consented_at
 * @property string $token
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_notes
 * @property int|null $revoked_by
 * @property Carbon|null $revoked_at
 * @property string|null $revoke_reason
 * @property Carbon $created_at
 */
class FormSubmission extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => SubmissionStatus::class,
            'data' => 'array',
            'files' => 'array',
            'consented_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function formattedNumber(): string
    {
        return str_pad((string) $this->number, 5, '0', STR_PAD_LEFT);
    }

    public function definition(): ?PublicForm
    {
        return FormRegistry::find($this->form);
    }

    public function formTitle(): string
    {
        return $this->definition()?->title() ?? $this->form;
    }

    public function hasPermit(): bool
    {
        return in_array($this->status, [SubmissionStatus::Approved, SubmissionStatus::Revoked], true)
            && ($this->definition()?->issuesPermit() ?? false);
    }

    public function permitUrl(): string
    {
        return route('permits.show', $this->token);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
