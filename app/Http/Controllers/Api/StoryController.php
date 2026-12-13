<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Story;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoryController extends Controller
{
    /** Public list of published stories with search, category filter and sorting. */
    public function index(Request $request)
    {
        $query = Story::published()
            ->with(['author:id,name,username,avatar,is_verified', 'category:id,name,name_si,slug'])
            ->withCount('publishedChapters as chapters_count');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                foreach (['title_en', 'title_si', 'summary_en', 'summary_si'] as $col) {
                    $w->orWhere($col, 'like', "%{$q}%");
                }
            });
        }

        if ($category = $request->query('category')) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $category)->orWhere('id', $category));
        } elseif ($genre = $request->query('genre')) {
            $query->where('genre', $genre);
        }

        match ($request->query('sort')) {
            'popular' => $query->orderByDesc('views_count'),
            'title' => $query->orderBy('title'),
            default => $query->latest('updated_at'),
        };

        return $query->paginate(12);
    }

    public function categories()
    {
        return response()->json(Category::ordered());
    }

    /** Kept for older clients: plain list of category names. */
    public function genres()
    {
        return response()->json(Category::names());
    }

    /** A story with both language versions. Drafts are visible only to the author. */
    public function show(Request $request, Story $story)
    {
        $isOwner = $this->isOwner($request, $story);
        abort_if($story->status !== 'published' && ! $isOwner, 404);

        if (! $isOwner) {
            $story->increment('views_count');
        }

        $chapters = ($isOwner ? $story->chapters() : $story->publishedChapters())
            ->get(['id', 'story_id', 'title', 'title_en', 'title_si', 'chapter_number', 'status', 'views_count', 'published_at', 'updated_at']);

        return response()->json([
            'story' => $story->toReaderArray(),
            'chapters' => $chapters,
            'is_owner' => $isOwner,
        ]);
    }

    /** Stories written by the logged-in user, drafts included. */
    public function mine(Request $request)
    {
        return $request->user()->stories()
            ->with('category:id,name,name_si')
            ->withCount('chapters')
            ->latest('updated_at')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $story = $request->user()->stories()->create($data);

        return response()->json([
            'story' => $story->fresh()->toReaderArray(),
            'message' => $story->status === 'published' ? 'Story published!' : 'Draft saved.',
            'urls' => $this->urls($story),
        ], 201);
    }

    public function update(Request $request, Story $story)
    {
        abort_unless($this->isOwner($request, $story), 403, 'You do not own this story.');

        $data = $this->validated($request, $story);
        $oldCover = $story->cover_image;
        $story->update($data);

        if ($oldCover && $oldCover !== $story->cover_image) {
            Uploads::delete($oldCover);
        }

        return response()->json([
            'story' => $story->fresh()->toReaderArray(),
            'message' => $story->status === 'published' ? 'Story published!' : 'Draft saved.',
            'urls' => $this->urls($story),
        ]);
    }

    public function destroy(Request $request, Story $story)
    {
        abort_unless($this->isOwner($request, $story), 403, 'You do not own this story.');
        $story->delete();

        return response()->json(['message' => 'Story deleted']);
    }

    /**
     * Validate the bilingual story details (the reading content lives in chapters).
     * Drafts need a title; publishing also needs a category, and a description in a
     * language needs a title in that language.
     */
    private function validated(Request $request, ?Story $story = null): array
    {
        $userId = $request->user()->id;
        $keepsExistingCover = $story && $story->cover_image && $request->input('cover_image') === $story->cover_image;

        $validator = validator($request->all(), [
            'title_en' => ['nullable', 'string', 'max:200'],
            'title_si' => ['nullable', 'string', 'max:200'],
            'summary_en' => ['nullable', 'string', 'max:1000'],
            'summary_si' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'tags' => ['nullable'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'is_completed' => ['sometimes', 'boolean'],
            // Only covers this user uploaded through POST /api/upload-image (folder=covers).
            'cover_image' => ['nullable', 'string', 'max:500'],
        ]);

        $validator->after(function (Validator $v) use ($request, $story, $keepsExistingCover, $userId) {
            $data = $request->all();

            if (filled($data['cover_image'] ?? null) && ! $keepsExistingCover
                && ! Uploads::isOwnedUpload($data['cover_image'], 'covers', $userId)) {
                $v->errors()->add('cover_image', 'The cover image was not found. Please upload it again.');
            }

            if (($data['status'] ?? null) !== 'published') {
                if (blank($data['title_en'] ?? null) && blank($data['title_si'] ?? null)) {
                    $v->errors()->add('title', 'Give your story a title (English or Sinhala) before saving.');
                }

                return;
            }

            if (blank($data['title_en'] ?? null) && blank($data['title_si'] ?? null)) {
                $v->errors()->add('title', 'Give your story a title (English or Sinhala) before publishing.');
            }
            foreach (Story::LANGUAGES as $l) {
                if (filled($data["summary_{$l}"] ?? null) && blank($data["title_{$l}"] ?? null)) {
                    $name = $l === 'en' ? 'English' : 'Sinhala';
                    $v->errors()->add("title_{$l}", "Add a {$name} title to go with the {$name} description.");
                }
            }
            if (blank($data['category_id'] ?? null)) {
                $v->errors()->add('category_id', 'Choose a category before publishing.');
            }
        });

        $data = $validator->validate();

        foreach (['title_en', 'title_si', 'summary_en', 'summary_si'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }
        $data['tags'] = $this->normaliseTags($request->input('tags'));
        $data['cover_image'] = $data['cover_image'] ?? null;
        $data['is_completed'] = (bool) ($data['is_completed'] ?? false);

        return $data;
    }

    /** Accept "a, b, c" or ["a","b"]; keep up to 10 unique tags of 30 chars. */
    private function normaliseTags(mixed $tags): array
    {
        $list = is_array($tags) ? $tags : explode(',', (string) $tags);

        return collect($list)
            ->map(fn ($t) => Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $t)), " #\t\n"), 30, ''))
            ->filter()
            ->unique(fn ($t) => mb_strtolower($t))
            ->take(10)
            ->values()
            ->all();
    }

    private function urls(Story $story): array
    {
        return [
            'view' => route('stories.show', $story),
            'edit' => route('writer.stories.edit', $story),
        ];
    }

    private function isOwner(Request $request, Story $story): bool
    {
        $user = $request->user('sanctum') ?? $request->user();

        return $user && $user->id === $story->user_id;
    }
}
