<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Bilingual (English / Sinhala) stories.
 *
 * - New `categories` table replaces the hard-coded genre list (stories.genre is kept
 *   as a denormalised copy of the category name so existing listings keep working).
 * - title_en/title_si, summary_en/summary_si and content_en/content_si hold the two
 *   language versions. `title` / `description` / `language` are kept as derived
 *   display columns (see Story::syncDerivedColumns()).
 * - views -> views_count, plus tags (JSON) and published_at.
 */
return new class extends Migration
{
    private const CATEGORIES = [
        ['Romance', 'ආදර'],
        ['Fantasy', 'මනඃකල්පිත'],
        ['Horror', 'භීෂණ'],
        ['Mystery', 'අභිරහස්'],
        ['Science Fiction', 'විද්‍යා ප්‍රබන්ධ'],
        ['Adventure', 'වික්‍රමාන්විත'],
        ['Teen Fiction', 'යොවුන් ප්‍රබන්ධ'],
        ['Humor', 'හාස්‍ය'],
        ['Drama', 'නාට්‍ය'],
        ['Poetry', 'කාව්‍ය'],
        ['Historical', 'ඓතිහාසික'],
        ['Non-Fiction', 'ප්‍රබන්ධ නොවන'],
    ];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('name_si', 80)->nullable();
            $table->string('slug', 60)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        foreach (self::CATEGORIES as $i => [$name, $si]) {
            DB::table('categories')->insert([
                'name' => $name, 'name_si' => $si, 'slug' => Str::slug($name),
                'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Schema::table('stories', function (Blueprint $table) {
            $table->string('title_en', 200)->nullable()->after('title');
            $table->string('title_si', 200)->nullable()->after('title_en');
            $table->text('summary_en')->nullable()->after('description');
            $table->text('summary_si')->nullable()->after('summary_en');
            $table->longText('content_en')->nullable()->after('summary_si');
            $table->longText('content_si')->nullable()->after('content_en');
            $table->foreignId('category_id')->nullable()->after('cover_image')->constrained()->nullOnDelete();
            $table->json('tags')->nullable()->after('category_id');
            $table->timestamp('published_at')->nullable()->after('views');
        });

        Schema::table('stories', function (Blueprint $table) {
            $table->renameColumn('views', 'views_count');
        });

        Schema::table('stories', function (Blueprint $table) {
            // Drafts may be saved before a summary is written.
            $table->text('description')->nullable()->change();
            $table->string('genre', 50)->nullable()->change();
        });

        // Move existing single-language stories into the matching language columns.
        $categories = DB::table('categories')->pluck('id', 'name');
        foreach (DB::table('stories')->get() as $story) {
            $isSinhala = preg_match('/\p{Sinhala}/u', $story->title.' '.$story->description) === 1
                || $story->language === 'Sinhala';
            $suffix = $isSinhala ? 'si' : 'en';

            DB::table('stories')->where('id', $story->id)->update([
                "title_{$suffix}" => $story->title,
                "summary_{$suffix}" => $story->description,
                'category_id' => $categories[$story->genre] ?? null,
                'language' => $isSinhala ? 'Sinhala' : 'English',
                'published_at' => $story->status === 'published' ? $story->created_at : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['title_en', 'title_si', 'summary_en', 'summary_si', 'content_en', 'content_si', 'tags', 'published_at']);
        });

        Schema::table('stories', function (Blueprint $table) {
            $table->renameColumn('views_count', 'views');
        });

        Schema::dropIfExists('categories');
    }
};
