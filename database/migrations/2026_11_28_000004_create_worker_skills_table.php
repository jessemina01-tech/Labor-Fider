<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Many-to-many pivot between worker_profiles and skills. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('worker_profiles')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->unique(['worker_id', 'skill_id']);              // a skill can be added once per worker
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_skills');
    }
};
