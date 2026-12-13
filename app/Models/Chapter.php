<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chapter extends Model
{
    public const LANGUAGES = ['en', 'si'];

    protected $fillable = [
        'title_en', 'title_si', 'content_en', 'content_si',
        'chapter_number', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'chapter_number' => 'integer',
            'views_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Chapter $chapter) {
            // `title` is the display title used by lists; English preferred.
            $chapter->title = $chapter->title_en ?: ($chapter->title_si ?: 'Chapter '.$chapter->chapter_number);

            if ($chapter->status === 'published' && ! $chapter->published_at) {
                $chapter->published_at = now();
            }
        });

        // First publish of a chapter in a live story → notify the author's followers.
        $notify = function (Chapter $chapter) {
            $story = $chapter->story;
            if ($story && $story->status === 'published') {
                $story->notifyFollowers($chapter);
            }
        };
        static::created(fn (Chapter $c) => $c->published_at && $notify($c));
        static::updated(fn (Chapter $c) => $c->wasChanged('published_at') && $c->published_at && ! $c->getOriginal('published_at') && $notify($c));
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    /** Languages that have both a title and readable content. */
    public function availableLanguages(): array
    {
        return array_values(array_filter(
            self::LANGUAGES,
            fn ($l) => filled($this->{"title_{$l}"}) && ! HtmlSanitizer::isBlank($this->{"content_{$l}"})
        ));
    }

    public function readMinutes(string $lang): int
    {
        $words = HtmlSanitizer::wordCount($this->{"content_{$lang}"});

        return $words ? max(1, (int) ceil($words / Story::WORDS_PER_MINUTE)) : 0;
    }

    /** Availability badge for lists: "සිංහල", "EN" or "සිං | EN". */
    public function getLanguageBadgeAttribute(): string
    {
        $langs = $this->availableLanguages();

        return match (true) {
            count($langs) === 2 => 'සිං | EN',
            $langs === ['si'] => 'සිංහල',
            $langs === ['en'] => 'EN',
            default => '',
        };
    }

    /** Short label for lists, e.g. "Chapter 3: The Storm". */
    public function getLabelAttribute(): string
    {
        return "Chapter {$this->chapter_number}: {$this->title}";
    }

    /** JSON shape shared by the chapter editor, the API and the React reader. */
    public function toReaderArray(): array
    {
        return [
            'id' => $this->id,
            'story_id' => $this->story_id,
            'chapter_number' => $this->chapter_number,
            'title_en' => $this->title_en,
            'title_si' => $this->title_si,
            'content_en' => $this->content_en,
            'content_si' => $this->content_si,
            'status' => $this->status,
            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'languages' => $this->availableLanguages(),
        ];
    }
}
