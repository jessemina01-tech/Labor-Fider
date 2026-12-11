<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The worker's answer to a request:
 *  - worker_note  : reason when rejecting (required by the app), optional message when accepting
 *  - responded_at : when the worker accepted / rejected
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_requests', function (Blueprint $table) {
            $table->text('worker_note')->nullable()->after('status');
            $table->timestamp('responded_at')->nullable()->after('worker_note');
        });

        DB::statement('ALTER TABLE job_requests ADD CONSTRAINT job_requests_worker_note_len CHECK (worker_note IS NULL OR char_length(worker_note) <= 500)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE job_requests DROP CONSTRAINT IF EXISTS job_requests_worker_note_len');
        Schema::table('job_requests', function (Blueprint $table) {
            $table->dropColumn(['worker_note', 'responded_at']);
        });
    }
};
