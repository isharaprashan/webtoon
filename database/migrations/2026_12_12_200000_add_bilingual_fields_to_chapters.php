<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bilingual (English / Sinhala) chapters with rich HTML content.
 *
 * - title_en/title_si + content_en/content_si (rich HTML from the chapter editor).
 * - position -> chapter_number, views -> views_count.
 * - `title` stays as a derived display column (see Chapter::syncDerivedColumns());
 *   the old plain-text `content` column is converted into HTML paragraphs and removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->string('title_en', 200)->nullable()->after('title');
            $table->string('title_si', 200)->nullable()->after('title_en');
            $table->longText('content_en')->nullable()->after('content');
            $table->longText('content_si')->nullable()->after('content_en');
        });

        Schema::table('chapters', function (Blueprint $table) {
            $table->renameColumn('position', 'chapter_number');
        });
        Schema::table('chapters', function (Blueprint $table) {
            $table->renameColumn('views', 'views_count');
        });

        foreach (DB::table('chapters')->get() as $chapter) {
            $suffix = preg_match('/\p{Sinhala}/u', $chapter->title.' '.$chapter->content) === 1 ? 'si' : 'en';

            DB::table('chapters')->where('id', $chapter->id)->update([
                "title_{$suffix}" => $chapter->title,
                "content_{$suffix}" => $this->plainTextToHtml((string) $chapter->content),
            ]);
        }

        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn('content');
        });
    }

    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->longText('content')->nullable()->after('title');
        });

        foreach (DB::table('chapters')->get() as $chapter) {
            $html = $chapter->content_en ?: $chapter->content_si;
            $text = trim(html_entity_decode(strip_tags(preg_replace('~</p>\s*~i', "\n\n", (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            DB::table('chapters')->where('id', $chapter->id)->update(['content' => $text]);
        }

        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn(['title_en', 'title_si', 'content_en', 'content_si']);
        });
        Schema::table('chapters', function (Blueprint $table) {
            $table->renameColumn('chapter_number', 'position');
        });
        Schema::table('chapters', function (Blueprint $table) {
            $table->renameColumn('views_count', 'views');
        });
    }

    /** "Para one\n\nPara two" -> "<p>Para one</p><p>Para two</p>" (line breaks kept as <br>). */
    private function plainTextToHtml(string $text): ?string
    {
        $paragraphs = preg_split('/\R\s*\R/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        if (! $paragraphs) {
            return null;
        }

        return implode('', array_map(
            fn ($p) => '<p>'.nl2br(e(trim($p)), false).'</p>',
            $paragraphs
        ));
    }
};
