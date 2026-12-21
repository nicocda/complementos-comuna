<?php

namespace App\Filament\Resources\FormSubmissions\Schemas;

use App\Enums\SubmissionStatus;
use App\Models\FormSubmission;
use App\PublicForms\FormField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FormSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(function (FormSubmission $record): array {
            $revoked = $record->status === SubmissionStatus::Revoked;

            $sections = [
                Section::make('Estado')->columns(3)->columnSpanFull()->schema([
                    TextEntry::make('status')->label('Estado')->badge(),
                    TextEntry::make('form')->label('Formulario')->state($record->formTitle()),
                    TextEntry::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i'),
                    TextEntry::make('reviewer.name')->label('Revisada por')->placeholder('—'),
                    TextEntry::make('reviewed_at')->label('Fecha de revisión')->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('review_notes')->label('Observaciones / motivo')->placeholder('—'),
                    TextEntry::make('revoker.name')->label('Anulada por')->visible($revoked),
                    TextEntry::make('revoked_at')->label('Fecha de anulación')->dateTime('d/m/Y H:i')->visible($revoked),
                    TextEntry::make('revoke_reason')->label('Motivo de anulación')->visible($revoked),
                ]),
            ];

            foreach ($record->definition()?->sections() ?? [] as $title => $fields) {
                $sections[] = Section::make($title)->columns(2)->columnSpanFull()->schema(
                    array_map(fn (FormField $field) => self::entry($record, $field), $fields),
                );
            }

            return $sections;
        });
    }

    private static function entry(FormSubmission $record, FormField $field): TextEntry
    {
        $entry = TextEntry::make('answer_'.$field->name)->label($field->label)->placeholder('—');

        if (! $field->isFile()) {
            return $entry->state($record->data[$field->name] ?? null);
        }

        $file = $record->files[$field->name] ?? null;

        return $file === null ? $entry : $entry
            ->state('Descargar: '.$file['name'])
            ->color('primary')
            ->url(route('form-submissions.file', [$record, $field->name]));
    }
}
