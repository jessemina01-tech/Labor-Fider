<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database roles, function, trigger and Row-Level Security.
 * The SQL lives in database/sql/*.sql so it can also be run by hand
 * in the Supabase SQL editor / psql. MUST be run with the owner
 * connection:  php artisan migrate --database=pgsql_admin
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['001_roles', '002_functions_triggers', '003_privileges_rls'] as $file) {
            DB::unprepared(file_get_contents(database_path("sql/{$file}.sql")));
        }
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DO $$
            DECLARE p record;
            BEGIN
              FOR p IN SELECT policyname, tablename FROM pg_policies
                       WHERE schemaname = 'public'
                         AND tablename IN ('users','worker_profiles','skills','worker_skills','job_requests','reviews')
              LOOP
                EXECUTE format('DROP POLICY %I ON public.%I', p.policyname, p.tablename);
              END LOOP;
            END $$;
            DROP TRIGGER IF EXISTS trg_reviews_integrity ON public.reviews;
            DROP FUNCTION IF EXISTS public.reviews_integrity();
            DROP FUNCTION IF EXISTS public.worker_avg_rating(bigint);
            DROP FUNCTION IF EXISTS app.is_admin();
            DROP FUNCTION IF EXISTS app.role();
            DROP FUNCTION IF EXISTS app.uid();
            SQL);
        // Roles are kept on purpose (they may own grants elsewhere).
    }
};
