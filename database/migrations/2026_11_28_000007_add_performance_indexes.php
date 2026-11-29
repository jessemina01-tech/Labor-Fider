<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns the application filters / joins on.
 * (PostgreSQL does NOT index foreign-key columns automatically.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->index('location', 'idx_worker_profiles_location');
            $table->index('availability', 'idx_worker_profiles_availability');
        });
        Schema::table('worker_skills', function (Blueprint $table) {
            $table->index('skill_id', 'idx_worker_skills_skill');  // reverse lookup: workers by skill
        });
        Schema::table('job_requests', function (Blueprint $table) {
            $table->index('customer_id', 'idx_job_requests_customer');
            $table->index(['worker_id', 'status'], 'idx_job_requests_worker_status'); // worker inbox
            $table->index('status', 'idx_job_requests_status');                       // admin filters
            $table->index('skill_id', 'idx_job_requests_skill');
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->index('worker_id', 'idx_reviews_worker');       // average rating per worker
            $table->index('customer_id', 'idx_reviews_customer');
        });

        // Trigram indexes make ILIKE '%term%' searches (name / municipality) index-assisted.
        DB::statement('CREATE SCHEMA IF NOT EXISTS extensions');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA extensions');
        DB::statement('CREATE INDEX idx_users_name_trgm ON users USING gin (name extensions.gin_trgm_ops)');
        DB::statement('CREATE INDEX idx_worker_profiles_location_trgm ON worker_profiles USING gin (location extensions.gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_users_name_trgm');
        DB::statement('DROP INDEX IF EXISTS idx_worker_profiles_location_trgm');
        Schema::table('reviews', fn (Blueprint $t) => $t->dropIndex('idx_reviews_customer'));
        Schema::table('reviews', fn (Blueprint $t) => $t->dropIndex('idx_reviews_worker'));
        Schema::table('job_requests', function (Blueprint $t) {
            $t->dropIndex('idx_job_requests_skill');
            $t->dropIndex('idx_job_requests_status');
            $t->dropIndex('idx_job_requests_worker_status');
            $t->dropIndex('idx_job_requests_customer');
        });
        Schema::table('worker_skills', fn (Blueprint $t) => $t->dropIndex('idx_worker_skills_skill'));
        Schema::table('worker_profiles', function (Blueprint $t) {
            $t->dropIndex('idx_worker_profiles_availability');
            $t->dropIndex('idx_worker_profiles_location');
        });
    }
};
