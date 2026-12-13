<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\ChapterController as ApiChapterController;
use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Story;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Chapter writing pages. The editor itself is a React app
 * (resources/js/chapter-editor.jsx) that saves through the chapter API.
 */
class WriterChapterController extends Controller
{
    public function create(Request $request, Story $story): View
    {
        $this->authorizeOwner($request, $story);

        return $this->editor($story, null);
    }

    public function edit(Request $request, Story $story, Chapter $chapter): View
    {
        $this->authorizeOwner($request, $story);
        abort_unless($chapter->story_id === $story->id, 404);

        return $this->editor($story, $chapter);
    }

    public function destroy(Request $request, Story $story, Chapter $chapter): RedirectResponse
    {
        $this->authorizeOwner($request, $story);
        abort_unless($chapter->story_id === $story->id, 404);

        $chapter->delete();
        ApiChapterController::renumber($story);

        return redirect()->route('writer.stories.edit', $story)
            ->with('success', 'Chapter deleted.');
    }

    private function editor(Story $story, ?Chapter $chapter): View
    {
        $nextNumber = ($story->chapters()->max('chapter_number') ?? 0) + 1;

        return view('writer.chapter-editor', [
            'story' => $story,
            'chapter' => $chapter,
            'editorProps' => [
                'chapter' => $chapter?->toReaderArray(),
                'story' => [
                    'slug' => $story->slug,
                    'title' => $story->title,
                    'title_en' => $story->title_en,
                    'title_si' => $story->title_si,
                    'status' => $story->status,
                ],
                'nextNumber' => $nextNumber,
                'author' => auth()->user()->toAuthorArray(),
                'urls' => [
                    'api' => url('/api'),
                    'back' => route('writer.stories.edit', $story),
                    'story' => route('stories.show', $story),
                    'view' => $chapter ? route('chapters.show', [$story, $chapter]) : null,
                ],
            ],
        ]);
    }

    private function authorizeOwner(Request $request, Story $story): void
    {
        abort_unless($request->user()->id === $story->user_id, 403, 'You do not own this story.');
    }
}
