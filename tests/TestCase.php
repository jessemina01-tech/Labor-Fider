<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety net: RefreshDatabase empties the database, so a test that uses it may only
     * run against a LOCAL database whose name contains "test" - never against Supabase.
     * Runs before the tables are rebuilt.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $connection = config('database.connections.'.config('database.default'), []);

            if ($message = SafeTestDatabase::problem($connection)) {
                throw new RuntimeException($message);
            }
        }
    }
}
