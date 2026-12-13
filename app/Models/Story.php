<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Notifications\NewContentPublished;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class Story extends Model
{
    public const LANGUAGES = ['en', 'si'];

    public const WORDS_PER_MINUTE = 200;

    protected $fillable = [
        'title_en', 'title_si', 'summary_en', 'summary_si',
        'cover_image', 'category_id', 'tags', 'status', 'is_completed',
    ];

    protected $appends = ['cover_url'];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
            'tags' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Story $story) {
            $story->syncDerivedColumns();
        });

        static::creating(function (Story $story) {
            $base = Str::slug($story->title_en ?: $story->title) ?: 'story';
            $story->slug = Str::limit($base, 80, '').'-'.Str::lower(Str::random(6));
        });

        // First publish → tell the author's followers.
        static::created(fn (Story $s) => $s->published_at && $s->status === 'published' && $s->notifyFollowers());
        static::updated(fn (Story $s) => $s->wasChanged('published_at') && $s->published_at && ! $s->getOriginal('published_at') && $s->notifyFollowers());

        static::deleting(function (Story $story) {
            Uploads::delete($story->cover_image);
        });
    }

    /**
     * Keep the single-language display columns (used by cards, search and listings)
     * in step with the bilingual fields. English is preferred when both exist.
     */
    public function syncDerivedColumns(): void
    {
        $this->title = $this->title_en ?: ($this->title_si ?: 'Untitled story');
        $this->description = $this->summary_en ?: $this->summary_si;

        if ($this->isDirty('category_id')) {
            $this->genre = $this->category_id ? Category::find($this->category_id)?->name : null;
        }

        $langs = $this->availableLanguages();
        $this->language = match (true) {
            count($langs) === 2 => 'English & Sinhala',
            $langs === ['si'] => 'Sinhala',
            default => 'English',
        };

        if ($this->status === 'published' && ! $this->published_at) {
            $this->published_at = now();
        }
    }

    /** Languages the story's details are written in (a title in that language). */
    public function availableLanguages(): array
    {
        return array_values(array_filter(self::LANGUAGES, fn ($l) => filled($this->{"title_{$l}"})));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getCoverUrlAttribute(): ?string
    {
        return Uploads::url($this->cover_image);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('chapter_number');
    }

    public function publishedChapters(): HasMany
    {
        return $this->chapters()->where('status', 'published');
    }

    /** Readers who saved this story to their library. */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(StoryRating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** {average, count, distribution[5..1]} for the reviews section. */
    public function ratingSummary(): array
    {
        $counts = $this->ratings()->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $count = (int) $counts->sum();
        $sum = $counts->reduce(fn ($carry, $total, $rating) => $carry + $rating * $total, 0);

        return [
            'average' => $count ? round($sum / $count, 1) : null,
            'count' => $count,
            'distribution' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($r) => [$r => (int) ($counts[$r] ?? 0)])->all(),
        ];
    }

    public function notifyFollowers(?Chapter $chapter = null): void
    {
        $author = $this->author()->first();
        $followers = $author?->followers()->where('users.id', '!=', $author->id)->where('status', 'active')->get();

        if ($followers && $followers->isNotEmpty()) {
            $this->setRelation('author', $author);
            Notification::send($followers, new NewContentPublished($this, $chapter));
        }
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /** The JSON shape shared by the Studio, the API and the React reader. */
    public function toReaderArray(): array
    {
        $this->loadMissing(['author:id,name,username,avatar,bio,is_verified', 'category:id,name,name_si,slug']);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title_en' => $this->title_en,
            'title_si' => $this->title_si,
            'summary_en' => $this->summary_en,
            'summary_si' => $this->summary_si,
            'cover_image' => $this->cover_image,
            'cover_url' => $this->cover_url,
            'category_id' => $this->category_id,
            'category' => $this->category?->only(['id', 'name', 'name_si', 'slug']),
            'tags' => $this->tags ?? [],
            'status' => $this->status,
            'is_completed' => $this->is_completed,
            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'languages' => $this->availableLanguages(),
            'is_featured' => (bool) $this->is_featured,
            'author' => $this->author?->toAuthorArray(),
        ];
    }
}
