<?php

namespace App\Filament\Resources\FormSubmissions\Tables;

use App\Enums\SubmissionStatus;
use App\Models\FormSubmission;
use App\PublicForms\FormRegistry;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FormSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('number', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('N°')
                    ->formatStateUsing(fn (FormSubmission $record) => $record->formattedNumber())
                    ->sortable()
                    ->searchable(),
                TextColumn::make('status')->label('Estado')->badge()->sortable(),
                TextColumn::make('form')
                    ->label('Formulario')
                    ->formatStateUsing(fn (FormSubmission $record) => $record->formTitle())
                    ->wrap(),
                TextColumn::make('applicant_name')->label('Persona')->searchable()->sortable(),
                TextColumn::make('unique_value')->label('N° de serie / clave')->searchable()->placeholder('—'),
                TextColumn::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(SubmissionStatus::class),
                SelectFilter::make('form')->label('Formulario')->options(FormRegistry::options()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
