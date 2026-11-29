<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Tells PostgreSQL who is making the request so Row-Level Security policies
 * (database/sql/003_privileges_rls.sql) can use app.uid() / app.role().
 *
 * Laravel authenticates users itself, so Supabase's auth.uid() is not available;
 * this session setting is the bridge between Laravel auth and database security.
 */
final class DbContext
{
    public static function set(?User $user): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // is_local = false -> value lasts for the whole connection (one connection per request).
        DB::select(
            "select set_config('app.user_id', ?, false), set_config('app.user_role', ?, false)",
            [$user ? (string) $user->id : '', $user?->role ?? '']
        );
    }
}
