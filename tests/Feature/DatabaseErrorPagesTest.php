<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DatabaseErrorPagesTest extends TestCase
{
    private function failWith(string $message): void
    {
        Route::get('/_boom', fn () => throw new QueryException('sqlite', 'select * from users', [], new \Exception($message)));
    }

    public function test_outdated_schema_shows_friendly_page_without_leaking_sql(): void
    {
        config(['app.debug' => false]);
        $this->failWith('SQLSTATE[HY000]: General error: 1 no such column: last_seen_at');

        $this->get('/_boom')
            ->assertStatus(503)
            ->assertSee('Base de datos desactualizada')
            ->assertDontSee('last_seen_at')
            ->assertDontSee('select * from users');
    }

    public function test_debug_mode_shows_cause_and_hint(): void
    {
        config(['app.debug' => true]);
        $this->failWith('SQLSTATE[HY000]: General error: 1 no such table: fuel_entries');

        $this->get('/_boom')
            ->assertStatus(503)
            ->assertSee('php artisan migrate')
            ->assertSee('no such table: fuel_entries');
    }

    public function test_unreachable_database_has_its_own_message(): void
    {
        $this->failWith('SQLSTATE[HY000] [2002] Connection refused');

        $this->get('/_boom')->assertStatus(503)->assertSee('Sin conexión con la base de datos');
    }

    public function test_other_query_errors_get_generic_message(): void
    {
        $this->failWith('SQLSTATE[23000]: Integrity constraint violation');

        $this->get('/_boom')->assertStatus(503)->assertSee('No pudimos completar la operación');
    }

    public function test_json_requests_get_json_message(): void
    {
        $this->failWith('no such column: x');

        $this->getJson('/_boom')->assertStatus(503)->assertJsonStructure(['message']);
    }
}
