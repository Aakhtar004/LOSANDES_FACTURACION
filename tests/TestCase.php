<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\{DB, Schema};
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Tests require an isolated in-memory SQLite database.');
        }
        DB::unprepared(file_get_contents(__DIR__.'/Fixtures/schema.sqlite.sql'));
        (require database_path('migrations/2026_10_23_000001_add_costos_v03.php'))->up();
        (require database_path('migrations/2026_10_24_000002_ampliar_auditoria_detallada.php'))->up();
        config(['audit.console'=>false]);
    }
}
