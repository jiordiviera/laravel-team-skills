<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;

/**
 * Migrates and seeds ONCE per worker process, then runs every test inside a rolled-back transaction.
 *
 * Use it instead of RefreshDatabase in tests/Pest.php:
 *     uses(Tests\TestCase::class, Tests\Concerns\RefreshesAndSeedsDatabase::class)->in('Feature');
 *
 * Works with SQLite :memory: (the in-memory connection is kept between tests) and with one
 * database per parallel worker (Laravel's ParallelTesting appends the token to the name).
 */
trait RefreshesAndSeedsDatabase
{
    use RefreshDatabase;

    protected function refreshTestDatabase(): void
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->shouldDispatchMigrationEvents()
                ? $this->migrateDatabases()
                : $this->migrateDatabasesWithoutEvents();

            // One-time setup every test relies on, e.g. an OAuth personal access client:
            // $this->artisan('passport:client', ['--personal' => true, '--name' => 'Tests', '--no-interaction' => true]);

            $this->artisan('db:seed', ['--force' => true]);

            // Start the first test from the same clean container as the next ones.
            $this->app->forgetScopedInstances();
            $this->app[Kernel::class]->setArtisan(null);

            $this->updateLocalCacheOfInMemoryDatabases();

            RefreshDatabaseState::$migrated = true;
        }

        $this->beginDatabaseTransaction();
    }
}
