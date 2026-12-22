<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Support\QrCode;
use Illuminate\View\View;

/**
 * The permit ("oblea"): the holder prints it and anyone scanning its QR checks it is valid.
 */
class PermitController extends Controller
{
    public function __invoke(string $token): View
    {
        $submission = FormSubmission::query()->where('token', $token)->firstOrFail();

        abort_unless($submission->hasPermit(), 404);

        return view('public.permit', [
            'submission' => $submission,
            'details' => $submission->definition()?->permitDetails($submission->data) ?? [],
            'qr' => QrCode::dataUri($submission->permitUrl()),
        ]);
    }
}
