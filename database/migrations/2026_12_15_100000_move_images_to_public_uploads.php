<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Images now live in public/uploads/ (no storage:link). Widen the path columns and move
 * pictures saved by older versions (see App\Console\Commands\MoveUploads).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->string('cover_image', 500)->nullable()->change();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar', 500)->nullable()->change();
        });

        Artisan::call('toonlanka:move-uploads');
    }

    public function down(): void
    {
        // Files and paths stay where they are; the older storage/ copies are never deleted.
    }
};
