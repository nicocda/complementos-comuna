<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Turns common database failures into a readable message instead of a raw
 * stack trace. The exception is still reported (logged) by the handler.
 */
class DatabaseErrorResponder
{
    public const OUTDATED_SCHEMA = 'outdated_schema';

    public const UNREACHABLE = 'unreachable';

    public const GENERIC = 'generic';

    public function __invoke(QueryException $e, Request $request): SymfonyResponse
    {
        $kind = self::classify($e);
        [$title, $message] = self::texts($kind);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 503);
        }

        return new Response(view('errors.database', [
            'title' => $title,
            'message' => $message,
            // Technical detail only while debugging: never expose SQL in production.
            'detail' => config('app.debug') ? Str::before($e->getMessage(), ' (Connection:') : null,
            'hint' => config('app.debug') ? self::hint($kind) : null,
        ])->render(), 503);
    }

    public static function classify(QueryException $e): string
    {
        $message = Str::lower($e->getMessage());

        if (Str::contains($message, [
            'no such column', 'no such table', 'unknown column',
            'base table or view not found', 'undefined column', 'undefined table',
            "doesn't exist", 'does not exist',
        ])) {
            return self::OUTDATED_SCHEMA;
        }

        if (Str::contains($message, [
            'could not find driver', 'unable to open database file', 'connection refused',
            'access denied', 'server has gone away', 'connection timed out', 'getaddrinfo',
            'database is locked', 'readonly database',
        ])) {
            return self::UNREACHABLE;
        }

        return self::GENERIC;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function texts(string $kind): array
    {
        return match ($kind) {
            self::OUTDATED_SCHEMA => ['Base de datos desactualizada', 'El sistema se está actualizando o falta aplicar una actualización de la base de datos. Intentá de nuevo en unos minutos; si sigue igual, avisá a Sistemas.'],
            self::UNREACHABLE => ['Sin conexión con la base de datos', 'No se pudo acceder a la base de datos. Intentá de nuevo en unos minutos; si sigue igual, avisá a Sistemas.'],
            default => ['No pudimos completar la operación', 'Ocurrió un error al consultar los datos. Intentá de nuevo; si sigue igual, avisá a Sistemas.'],
        };
    }

    private static function hint(string $kind): ?string
    {
        return match ($kind) {
            self::OUTDATED_SCHEMA => 'Ejecutá: php artisan migrate',
            self::UNREACHABLE => 'Revisá DB_CONNECTION y las credenciales en el .env, y que el archivo/servidor de la base exista y tenga permisos.',
            default => null,
        };
    }
}
