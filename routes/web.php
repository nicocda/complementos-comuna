<?php

use App\Http\Controllers\PermitController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\RepairRequestDocumentController;
use App\Http\Controllers\SubmissionFileController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Same check as the panel (default panel): inactive users or users without a role get 403.
Route::middleware(Authenticate::class)
    ->prefix('reparaciones/{repairRequest}')
    ->name('repair-requests.')
    ->group(function () {
        Route::get('imprimir', [RepairRequestDocumentController::class, 'print'])->name('print');
        Route::get('firmado', [RepairRequestDocumentController::class, 'signedForm'])->name('signed-form');
    });

// Open to the community, without login.
Route::prefix('formularios/{form}')
    ->name('public-forms.')
    ->controller(PublicFormController::class)
    ->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'store')->middleware('throttle:10,10')->name('store');
        Route::get('enviado', 'sent')->name('sent');
    });

Route::get('oblea/{token}', PermitController::class)->middleware('throttle:60,1')->name('permits.show');

Route::get('inscripciones/{submission}/archivos/{field}', SubmissionFileController::class)
    ->middleware(Authenticate::class)
    ->name('form-submissions.file');
