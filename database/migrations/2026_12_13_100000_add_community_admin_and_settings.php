<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reader engagement, author onboarding, admin panel and site settings.
 *
 * users:   roles (reader / author / admin), verified badge, ban status, author profile fields
 * stories: is_featured (admin pick for the home page)
 * new:     favorites, follows, story_ratings, comments, site_visits, site_settings, notifications
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_author')->default(false)->after('bio');
            $table->boolean('is_admin')->default(false)->after('is_author');
            $table->boolean('is_verified')->default(false)->after('is_admin');
            $table->string('status', 20)->default('active')->after('is_verified'); // active | banned
            $table->string('primary_language', 10)->nullable()->after('status');  // en | si | both
            $table->string('social_link', 255)->nullable()->after('primary_language');
            $table->timestamp('author_since')->nullable()->after('social_link');
        });

        // Everyone who already writes keeps Author Mode.
        DB::table('users')->whereIn('id', DB::table('stories')->select('user_id'))
            ->update(['is_author' => true, 'author_since' => now()]);

        Schema::table('stories', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_completed');
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'story_id']);
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'author_id']);
        });

        Schema::create('story_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->timestamps();
            $table->unique(['user_id', 'story_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['story_id', 'created_at']);
        });

        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_hash', 64); // salted hash of IP + user agent (no raw IPs stored)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path', 255);
            $table->date('visited_on');
            $table->timestamp('created_at')->nullable();
            $table->index(['visited_on', 'visitor_hash']);
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('site_visits');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('story_ratings');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('favorites');

        Schema::table('stories', function (Blueprint $table) {
            $table->dropColumn('is_featured');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_author', 'is_admin', 'is_verified', 'status', 'primary_language', 'social_link', 'author_since']);
        });
    }
};
