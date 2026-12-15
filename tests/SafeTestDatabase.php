<?php

namespace Tests;

/**
 * Tests that use RefreshDatabase DROP EVERY TABLE of the database they connect to.
 * This class decides whether a connection is safe for that.
 */
final class SafeTestDatabase
{
    /** @return string|null  an error message, or null when the connection is safe */
    public static function problem(array $connection): ?string
    {
        $host = strtolower((string) ($connection['host'] ?? ''));
        $database = strtolower((string) ($connection['database'] ?? ''));

        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return "The tests would connect to '$host', which is not your own computer. They wipe every table, so they were stopped. "
                .'Use a LOCAL PostgreSQL and .env.testing (see README, Testing).';
        }
        if (! str_contains($database, 'test')) {
            return "The database '$database' does not look like a test database (its name must contain 'test'). The tests were stopped.";
        }

        return null;
    }
}
