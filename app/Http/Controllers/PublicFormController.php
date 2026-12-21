<?php

namespace App\Http\Controllers;

use App\PublicForms\FormRegistry;
use App\PublicForms\PublicForm;
use App\Services\FormSubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Pages open to anyone, without login.
 */
class PublicFormController extends Controller
{
    /** Hidden input that people never see; bots tend to fill it. */
    private const HONEYPOT = 'website';

    public function show(string $form): View
    {
        return view('public.form', ['form' => $this->published($form)]);
    }

    public function store(Request $request, string $form, FormSubmissionWorkflow $workflow): RedirectResponse
    {
        $definition = $this->published($form);
        $sent = redirect()->route('public-forms.sent', $definition->slug());

        if ($request->filled(self::HONEYPOT)) {
            return $sent;
        }

        $input = ['consent' => $request->input('consent')];
        $rules = ['consent' => ['accepted']];
        $attributes = ['consent' => 'aviso de datos personales'];

        foreach ($definition->fields() as $field) {
            $value = $field->isFile() ? $request->file($field->name) : $request->input($field->name);

            if (is_string($value) && $field->normalize !== null) {
                $value = ($field->normalize)($value);
            }

            $input[$field->name] = $value;
            $rules[$field->name] = $field->rules;
            $attributes[$field->name] = $field->label;
        }

        $validated = Validator::make($input, $rules, [], $attributes)->validate();
        unset($validated['consent']);

        $uploads = array_filter($validated, fn (mixed $value) => $value instanceof UploadedFile);
        $data = array_diff_key($validated, $uploads);

        $submission = $workflow->submit($definition, $data, $uploads);

        return $sent->with('submission_number', $submission->formattedNumber());
    }

    public function sent(string $form): View
    {
        return view('public.sent', ['form' => $this->published($form)]);
    }

    private function published(string $slug): PublicForm
    {
        $form = FormRegistry::find($slug);

        abort_if($form === null || ! $form->isPublished(), 404);

        return $form;
    }
}
