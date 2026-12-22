<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionFileController extends Controller
{
    public function __invoke(FormSubmission $submission, string $field): StreamedResponse
    {
        Gate::authorize('view', $submission);

        $path = $submission->files[$field]['path'] ?? null;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, "inscripcion-{$submission->formattedNumber()}-{$field}.{$extension}");
    }
}
