<?php

namespace App\Services;

use App\Models\FormSubmission;
use App\PublicForms\FormRegistry;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV of one form's submissions, ready to open in a spreadsheet.
 */
class FormSubmissionExport
{
    public function download(string $slug): StreamedResponse
    {
        $form = FormRegistry::find($slug);
        abort_if($form === null, 404);

        $fields = array_values(array_filter($form->fields(), fn ($field) => ! $field->isFile()));

        return response()->streamDownload(function () use ($slug, $fields) {
            $output = fopen('php://output', 'w');
            assert($output !== false);

            // BOM and ";" so Excel in Spanish opens it with accents and columns.
            fwrite($output, "\xEF\xBB\xBF");
            $write = fn (array $row) => fputcsv($output, array_map($this->safeCell(...), $row), ';', escape: '');

            $write(['N°', 'Estado', 'Recibida', ...array_column($fields, 'label')]);

            foreach (FormSubmission::query()->where('form', $slug)->orderBy('number')->lazy() as $submission) {
                $write([
                    $submission->formattedNumber(),
                    $submission->status->getLabel(),
                    $submission->created_at->format('d/m/Y H:i'),
                    ...array_map(fn ($field) => $submission->data[$field->name] ?? '', $fields),
                ]);
            }

            fclose($output);
        }, "{$slug}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Answers come from strangers: never let a spreadsheet run one as a formula. */
    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
