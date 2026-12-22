<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\PublicForms\FormRegistry;
use App\Services\FormSubmissionExport;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exportar planilla')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->schema([
                    Select::make('form')
                        ->label('Formulario')
                        ->options(FormRegistry::options())
                        ->default(array_key_first(FormRegistry::options()))
                        ->required(),
                ])
                ->action(fn (array $data) => app(FormSubmissionExport::class)->download($data['form'])),
        ];
    }
}
