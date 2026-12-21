<?php

namespace App\PublicForms;

use Closure;

/**
 * One input of a public form. The same definition drives the public page,
 * the validation, the panel detail and the spreadsheet export.
 */
final readonly class FormField
{
    /**
     * @param  'text'|'email'|'tel'|'file'  $type
     * @param  list<mixed>  $rules
     * @param  (Closure(string): string)|null  $normalize  applied before validating
     */
    public function __construct(
        public string $name,
        public string $label,
        public array $rules,
        public string $type = 'text',
        public ?string $help = null,
        public ?string $autocomplete = null,
        public ?string $inputMode = null,
        public ?Closure $normalize = null,
    ) {}

    public function isFile(): bool
    {
        return $this->type === 'file';
    }

    public function isRequired(): bool
    {
        return in_array('required', $this->rules, true);
    }
}
