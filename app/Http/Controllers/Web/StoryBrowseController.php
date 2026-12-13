<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Chapter;
use App\Models\Story;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoryBrowseController extends Controller
{
    public function home(): View
    {
        $popularStories = Story::published()
            ->with('author:id,name,username,avatar,is_verified')
            ->withCount('publishedChapters as chapters_count')
            ->orderByDesc('views_count')
            ->take(6)
            ->get();

        $latestStories = Story::published()
            ->with('author:id,name,username,avatar,is_verified')
            ->withCount('publishedChapters as chapters_count')
            ->latest('updated_at')
            ->take(8)
            ->get();

        // Admin-picked featured stories (/admin/settings or /admin/stories); falls back to the most read story.
        $featuredStories = Story::published()->where('is_featured', true)
            ->with('author:id,name,username,avatar,is_verified')
            ->withCount('publishedChapters as chapters_count')
            ->orderByDesc('views_count')
            ->take(8)
            ->get();
        $featuredStory = $featuredStories->first() ?? $popularStories->first() ?? $latestStories->first();

        $genreCounts = Story::published()
            ->selectRaw('genre, count(*) as total')
            ->groupBy('genre')
            ->pluck('total', 'genre');

        $stats = [
            'stories' => Story::published()->count(),
            'chapters' => Chapter::where('status', 'published')->count(),
            'writers' => User::where('is_author', true)->has('stories')->count(),
        ];

        return view('home', [
            'featuredStory' => $featuredStory,
            'featuredStories' => $featuredStories,
            'popularStories' => $popularStories,
            'latestStories' => $latestStories,
            'genres' => Category::names(),
            'genreCounts' => $genreCounts,
            'stats' => $stats,
        ]);
    }

    public function browse(Request $request): View
    {
        $query = Story::published()
            ->with('author:id,name,username,avatar,is_verified')
            ->withCount('publishedChapters as chapters_count');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('title_en', 'like', "%{$q}%")
                    ->orWhere('title_si', 'like', "%{$q}%")
                    ->orWhere('summary_en', 'like', "%{$q}%")
                    ->orWhere('summary_si', 'like', "%{$q}%")
                    ->orWhereJsonContains('tags', $q)
                    ->orWhereHas('author', fn ($a) => $a->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%"));
            });
        }

        if ($genre = $request->query('genre')) {
            $query->where('genre', $genre);
        }

        if ($completion = $request->query('completion')) {
            if ($completion === 'completed') {
                $query->where('is_completed', true);
            } elseif ($completion === 'ongoing') {
                $query->where('is_completed', false);
            }
        }

        match ($request->query('sort')) {
            'popular' => $query->orderByDesc('views_count'),
            'title' => $query->orderBy('title'),
            default => $query->latest('updated_at'),
        };

        $stories = $query->paginate(12)->withQueryString();

        return view('stories.browse', [
            'stories' => $stories,
            'genres' => Category::names(),
        ]);
    }

    public function show(Request $request, Story $story): View
    {
        $user = $request->user();
        $isOwner = $user && $user->id === $story->user_id;

        abort_if($story->status !== 'published' && ! $isOwner, 404);

        $chapters = ($isOwner ? $story->chapters() : $story->publishedChapters())->get();

        if (! $isOwner) {
            $story->increment('views_count');
        }

        $story->load(['author:id,name,username,avatar,bio,is_verified', 'category']);

        $firstPublished = $chapters->firstWhere('status', 'published');
        $rating = $story->ratingSummary();
        $readerProps = [
            'story' => $story->toReaderArray() + ['rating' => $rating],
            'chapterCount' => $chapters->where('status', 'published')->count(),
            'urls' => [
                'home' => route('home'),
                'browse' => route('stories.browse'),
                'firstChapter' => $firstPublished ? route('chapters.show', [$story, $firstPublished]) : null,
            ],
        ];

        $relatedStories = Story::published()
            ->where('id', '!=', $story->id)
            ->where('genre', $story->genre)
            ->with('author:id,name,username,avatar,is_verified')
            ->withCount('publishedChapters as chapters_count')
            ->orderByDesc('views_count')
            ->take(4)
            ->get();

        // Ratings & comments (first page server-side; more via /api/stories/{story}/comments)
        $comments = $story->comments()->with('user:id,name,username,avatar,is_verified,is_author')->latest()->paginate(10);
        $commentRatings = $story->ratings()->whereIn('user_id', $comments->pluck('user_id'))->pluck('rating', 'user_id');
        $reviewsProps = [
            'summary' => $rating,
            'myRating' => $user ? $story->ratings()->where('user_id', $user->id)->value('rating') : null,
            'canRate' => ! $isOwner,
            'isOwner' => $isOwner,
            'comments' => $comments->getCollection()->map(fn ($c) => $c->toPublicArray($commentRatings[$c->user_id] ?? null, $user))->all(),
            'total' => $comments->total(),
            'nextPage' => $comments->hasMorePages() ? 2 : null,
            'user' => $user ? ['id' => $user->id, 'name' => $user->name, 'initial' => $user->initial, 'avatar_url' => $user->avatar_url] : null,
            'urls' => [
                'api' => url("/api/stories/{$story->slug}"),
                'login' => route('login', ['return' => '/stories/'.$story->slug.'#reviews']),
                'register' => route('register'),
            ],
        ];

        return view('stories.show', [
            'story' => $story,
            'chapters' => $chapters,
            'isOwner' => $isOwner,
            'relatedStories' => $relatedStories,
            'readerProps' => $readerProps,
            'reviewsProps' => $reviewsProps,
            'isFavorited' => (bool) $user?->favorites()->whereKey($story->id)->exists(),
            'favoritesCount' => $story->favoritedBy()->count(),
            'isFollowing' => (bool) $user?->following()->whereKey($story->user_id)->exists(),
            'followerCount' => $story->author->followers()->count(),
        ]);
    }

    public function readChapter(Request $request, Story $story, Chapter $chapter): View
    {
        abort_unless($chapter->story_id === $story->id, 404);

        $user = $request->user();
        $isOwner = $user && $user->id === $story->user_id;

        abort_if(! $isOwner && ($story->status !== 'published' || $chapter->status !== 'published'), 404);

        $siblings = ($isOwner ? $story->chapters() : $story->publishedChapters())
            ->get(['id', 'title', 'title_en', 'title_si', 'chapter_number', 'status'])
            ->values();
        $index = $siblings->search(fn ($c) => $c->id === $chapter->id);

        if (! $isOwner) {
            $chapter->increment('views_count');
        }

        $story->load('author:id,name,username,avatar,is_verified');
        $link = fn ($c) => $c ? [
            'id' => $c->id,
            'chapter_number' => $c->chapter_number,
            'title_en' => $c->title_en,
            'title_si' => $c->title_si,
            'status' => $c->status,
            'url' => route('chapters.show', [$story, $c]),
        ] : null;

        $readerProps = [
            'chapter' => $chapter->toReaderArray(),
            'story' => [
                'slug' => $story->slug,
                'title_en' => $story->title_en,
                'title_si' => $story->title_si,
                'title' => $story->title,
                'url' => route('stories.show', $story),
            ],
            'author' => $story->author->toAuthorArray(),
            'prev' => $link($index > 0 ? $siblings[$index - 1] : null),
            'next' => $link($siblings[$index + 1] ?? null),
            'chapters' => $siblings->map($link)->all(),
            'isOwner' => $isOwner,
            'urls' => [
                'home' => route('home'),
                'browse' => route('stories.browse'),
                'edit' => $isOwner ? route('writer.chapters.edit', [$story, $chapter]) : null,
            ],
        ];

        return view('stories.reader', [
            'story' => $story,
            'chapter' => $chapter,
            'readerProps' => $readerProps,
        ]);
    }
}
