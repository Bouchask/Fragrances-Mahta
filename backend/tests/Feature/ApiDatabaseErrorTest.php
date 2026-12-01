<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiDatabaseErrorTest extends TestCase
{
    public function test_api_database_errors_do_not_expose_sql(): void
    {
        Log::spy();

        Route::get('/api/test-database-error', function () {
            DB::table('table_that_does_not_exist')
                ->where('phone', 'private-test-value')
                ->get();
        });

        $this->getJson('/api/test-database-error')
            ->assertInternalServerError()
            ->assertJsonPath(
                'message',
                'La requête a échoué à cause d’une erreur de base de données. Réessayez plus tard.',
            )
            ->assertDontSee('table_that_does_not_exist')
            ->assertDontSee('private-test-value');

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'API database query failed.'
                && str_contains($context['sql_template'] ?? '', '?')
                && !str_contains($context['sql_template'] ?? '', 'private-test-value'),
        );
    }
}
