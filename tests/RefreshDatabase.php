<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase as LaravelRefreshDatabase;

trait RefreshDatabase
{
    use LaravelRefreshDatabase;

    protected function migrateDatabases(): void
    {
        $connection = $this->app['db']->connection();
        if (! $this->app->environment('testing')
            || $connection->getDriverName() !== 'sqlite'
            || $connection->getDatabaseName() !== ':memory:'
            || collect($connection->select('PRAGMA database_list'))->contains(fn ($database) => $database->file !== '')) {
            throw new \RuntimeException('Tests require an isolated in-memory SQLite connection.');
        }

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }
}
