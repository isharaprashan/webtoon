<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two-step publishing: a story holds only its details (title, description, genre,
 * cover, tags, status) and all reading content lives in chapters.
 *
 * Any story body written in the earlier Studio becomes a new Chapter 1 (existing
 * chapters move down one number), then the story content columns are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (DB::table('stories')->get() as $story) {
            $hasEn = $this->hasText($story->content_en);
            $hasSi = $this->hasText($story->content_si);
            if (! $hasEn && ! $hasSi) {
                continue;
            }

            DB::table('chapters')->where('story_id', $story->id)->increment('chapter_number');

            $titleEn = $hasEn ? ($story->title_en ?: $story->title) : null;
            $titleSi = $hasSi ? ($story->title_si ?: $story->title) : null;

            DB::table('chapters')->insert([
                'story_id' => $story->id,
                'chapter_number' => 1,
                'title' => $titleEn ?: $titleSi,
                'title_en' => $titleEn,
                'title_si' => $titleSi,
                'content_en' => $hasEn ? $story->content_en : null,
                'content_si' => $hasSi ? $story->content_si : null,
                'status' => $story->status === 'published' ? 'published' : 'draft',
                'views_count' => 0,
                'published_at' => $story->status === 'published' ? ($story->published_at ?? $now) : null,
                'created_at' => $story->created_at ?? $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('stories', function (Blueprint $table) {
            $table->dropColumn(['content_en', 'content_si']);
        });
    }

    /** Restores the (empty) columns only; moved chapters stay chapters. */
    public function down(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->longText('content_en')->nullable()->after('summary_si');
            $table->longText('content_si')->nullable()->after('content_en');
        });
    }

    private function hasText(?string $html): bool
    {
        if ($html === null || trim($html) === '') {
            return false;
        }

        return str_contains($html, '<img') || trim(html_entity_decode(strip_tags($html))) !== '';
    }
};
