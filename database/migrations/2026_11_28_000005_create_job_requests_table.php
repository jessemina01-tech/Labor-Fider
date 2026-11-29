<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ON DELETE choices:
 *  - customer_id / worker_id : RESTRICT  -> job history is never silently lost
 *                              (admins deactivate accounts instead of deleting them)
 *  - skill_id                : SET NULL  -> removing a category keeps the request
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('worker_id')->constrained('worker_profiles')->restrictOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->text('description');
            $table->string('location', 150);
            $table->date('preferred_date');
            $table->string('status', 20)->default('pending');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE job_requests ADD CONSTRAINT job_requests_status_check CHECK (status IN ('pending','accepted','rejected','in_progress','completed','cancelled'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('job_requests');
    }
};
