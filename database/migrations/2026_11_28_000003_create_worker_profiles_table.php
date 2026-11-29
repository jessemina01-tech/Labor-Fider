<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-to-one with users (a worker account has exactly one profile).
 * ON DELETE CASCADE: deleting a user removes the profile.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('location', 100);                       // municipality / city
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('experience')->default(0); // years of experience
            $table->string('availability', 20)->default('available');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE worker_profiles ADD CONSTRAINT worker_profiles_availability_check CHECK (availability IN ('available','busy','unavailable'))");
        DB::statement('ALTER TABLE worker_profiles ADD CONSTRAINT worker_profiles_experience_check CHECK (experience BETWEEN 0 AND 70)');
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_profiles');
    }
};
