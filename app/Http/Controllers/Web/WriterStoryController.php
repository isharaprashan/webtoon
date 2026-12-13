<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Story;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WriterStoryController extends Controller
{
    public function dashboard(Request $request): View
    {
        $stories = $request->user()->stories()
            ->withCount('chapters')
            ->withCount('publishedChapters as published_chapters_count')
            ->latest('updated_at')
            ->get();

        $summary = [
            'total_stories' => $stories->count(),
            'published_stories' => $stories->where('status', 'published')->count(),
            'total_chapters' => $stories->sum('chapters_count'),
            'total_views' => $stories->sum('views_count'),
        ];

        return view('writer.dashboard', [
            'stories' => $stories,
            'summary' => $summary,
        ]);
    }

    /** Step 1: the story details form (no chapter writing here). */
    public function create(): View
    {
        return $this->studio(null);
    }

    /** Step 2: manage a story: its details on top, the chapter list below. */
    public function edit(Request $request, Story $story): View
    {
        $this->authorizeOwner($request, $story);

        return $this->studio($story);
    }

    private function studio(?Story $story): View
    {
        $chapters = $story
            ? $story->chapters()->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'chapter_number' => $c->chapter_number,
                    'title_en' => $c->title_en,
                    'title_si' => $c->title_si,
                    'status' => $c->status,
                    'views_count' => $c->views_count,
                    'languages' => $c->availableLanguages(),
                    'updated_at' => $c->updated_at?->toIso8601String(),
                    'urls' => [
                        'edit' => route('writer.chapters.edit', [$story, $c]),
                        'view' => route('chapters.show', [$story, $c]),
                    ],
                ])->all()
            : [];

        return view('writer.studio', [
            'story' => $story,
            'studioProps' => [
                'story' => $story?->toReaderArray(),
                'chapters' => $chapters,
                'categories' => Category::ordered(),
                'urls' => [
                    'api' => url('/api'),
                    'dashboard' => route('writer.dashboard'),
                    'view' => $story ? route('stories.show', $story) : null,
                    'addChapter' => $story ? route('writer.chapters.create', $story) : null,
                ],
            ],
        ]);
    }

    public function destroy(Request $request, Story $story): RedirectResponse
    {
        $this->authorizeOwner($request, $story);
        $story->delete();

        return redirect()->route('writer.dashboard')
            ->with('success', 'Story deleted.');
    }

    private function authorizeOwner(Request $request, Story $story): void
    {
        abort_unless($request->user()->id === $story->user_id, 403, 'You do not own this story.');
    }
}
