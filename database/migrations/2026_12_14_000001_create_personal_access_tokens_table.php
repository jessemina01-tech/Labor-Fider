<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel Sanctum's token table (same structure as the package's own migration) + our
 * database security for it (database/sql/005_api_tokens.sql: RLS, column privileges).
 * Do NOT also publish Sanctum's migration, or the table would be created twice.
 * Run with the owner connection:  php artisan migrate --database=pgsql_admin
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();      // SHA-256 hash of the token, never the token itself
            $table->text('abilities')->nullable();      // e.g. ["workers:read","requests:create"]
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        DB::unprepared(file_get_contents(database_path('sql/005_api_tokens.sql')));
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
