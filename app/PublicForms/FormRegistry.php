<?php

namespace App\PublicForms;

final class FormRegistry
{
    /** @var list<class-string<PublicForm>> */
    private const FORMS = [
        ScooterPermitForm::class,
    ];

    public static function find(string $slug): ?PublicForm
    {
        foreach (self::all() as $form) {
            if ($form->slug() === $slug) {
                return $form;
            }
        }

        return null;
    }

    /**
     * @return list<PublicForm>
     */
    public static function all(): array
    {
        return array_map(fn (string $class): PublicForm => new $class, self::FORMS);
    }

    /**
     * @return array<string, string> slug => title
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::all() as $form) {
            $options[$form->slug()] = $form->title();
        }

        return $options;
    }
}
