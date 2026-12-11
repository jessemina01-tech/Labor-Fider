<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profile pictures (for identification / safety of customers and workers).
 *
 * The picture itself lives in its own table (one-to-one with users) so that
 * ordinary `select * from users` queries never drag image data along. It is
 * stored as base64 text of an already-resized 400x400 JPEG (~30-60 KB), which
 * keeps it inside the normal database backup and works on every device that
 * shares the Supabase database. (For a large production site, use object storage.)
 * users.photo_updated_at is a tiny "has a photo / which version" marker.
 *
 * Run with the owner connection:  php artisan migrate --database=pgsql_admin
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('photo_updated_at')->nullable()->after('is_active');
        });

        Schema::create('user_photos', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('mime', 30)->default('image/jpeg');
            $table->text('data');                       // base64 JPEG
            $table->unsignedInteger('size_bytes');      // size of the decoded image
            $table->timestamps();
        });

        // ~300 KB of image once decoded; the app stores far less.
        DB::statement('ALTER TABLE user_photos ADD CONSTRAINT user_photos_size_check CHECK (char_length(data) <= 400000)');

        DB::unprepared(file_get_contents(database_path('sql/004_user_photos.sql')));   // privileges + RLS
    }

    public function down(): void
    {
        Schema::dropIfExists('user_photos');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('photo_updated_at');
        });
    }
};
