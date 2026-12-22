<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Published public forms
    |--------------------------------------------------------------------------
    |
    | Comma separated slugs of the forms the community can open. In production
    | nothing is published until the slug is listed in PUBLIC_FORMS_PUBLISHED,
    | so merging a new form never exposes it by itself.
    |
    */

    'published' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'PUBLIC_FORMS_PUBLISHED',
        env('APP_ENV') === 'production' ? '' : 'oblea-monopatin',
    ))))),

];
