<?php

namespace App\PublicForms;

/**
 * Base class of a form open to the community. To add a form: extend this class
 * and list it in FormRegistry. No migration is needed, answers are stored as JSON.
 *
 * Every form must have an "email" field, used to answer the person.
 */
abstract class PublicForm
{
    /** Used in the URL and stored with every submission: never change it once published. */
    abstract public function slug(): string;

    abstract public function title(): string;

    abstract public function description(): string;

    /**
     * @return array<string, list<FormField>> fields grouped by section title
     */
    abstract public function sections(): array;

    /** What the person accepts about the use of their personal data. */
    abstract public function privacyNotice(): string;

    /**
     * @param  array<string, string>  $data
     */
    abstract public function applicantName(array $data): string;

    /**
     * Value that cannot be repeated among pending or approved submissions (null: no restriction).
     *
     * @param  array<string, string>  $data
     */
    public function uniqueValue(array $data): ?string
    {
        return null;
    }

    public function uniqueValueField(): ?string
    {
        return null;
    }

    /** Whether approving a submission issues a QR permit ("oblea"). */
    public function issuesPermit(): bool
    {
        return false;
    }

    /**
     * What anyone scanning the permit QR gets to see, so keep it to the minimum.
     *
     * @param  array<string, string>  $data
     * @return array<string, string>
     */
    public function permitDetails(array $data): array
    {
        return [];
    }

    public function isPublished(): bool
    {
        return in_array($this->slug(), (array) config('public_forms.published'), true);
    }

    /**
     * @return list<FormField>
     */
    public function fields(): array
    {
        return array_merge(...array_values($this->sections()));
    }
}
