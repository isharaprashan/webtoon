<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Story;
use App\Support\DocxImporter;
use App\Support\DocxTemplate;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Validation\Validator;

class ChapterController extends Controller
{
    /** Read one chapter (both languages) with previous/next links. */
    public function show(Request $request, Story $story, Chapter $chapter)
    {
        abort_unless($chapter->story_id === $story->id, 404);

        $isOwner = $this->isOwner($request, $story);
        abort_if(! $isOwner && ($story->status !== 'published' || $chapter->status !== 'published'), 404);

        if (! $isOwner) {
            $chapter->increment('views_count');
        }

        $siblings = $this->siblings($story, $isOwner);
        $index = $siblings->search(fn ($c) => $c->id === $chapter->id);

        return response()->json([
            'chapter' => $chapter->toReaderArray(),
            'story' => $story->only(['id', 'slug', 'title', 'title_en', 'title_si']),
            'prev' => $index > 0 ? $siblings[$index - 1] : null,
            'next' => $siblings[$index + 1] ?? null,
            'chapters' => $siblings,
            'is_owner' => $isOwner,
        ]);
    }

    /**
     * POST /api/chapters/import-docx: Word file -> {title, content_html} for the active editor tab.
     * Embedded pictures are saved to public/uploads/chapters/.
     */
    public function importDocx(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'extensions:docx'],
        ], [
            'file.max' => 'Word files must be 10 MB or smaller.',
            'file.extensions' => 'Choose a Word document saved as .docx (older .doc files need to be re-saved as .docx).',
        ]);

        try {
            $result = (new DocxImporter($request->user()->id))->import($request->file('file')->getRealPath());
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($result['title'] === '' && HtmlSanitizer::isBlank($result['content_html'])) {
            throw ValidationException::withMessages(['file' => 'This Word document is empty. Add your chapter text and try again.']);
        }

        return response()->json($result);
    }

    /** GET /api/chapters/docx-template: ToonLanka_Chapter_Template.docx */
    public function docxTemplate(): BinaryFileResponse
    {
        $path = DocxTemplate::build(tempnam(sys_get_temp_dir(), 'tl-docx'));

        return response()->download($path, DocxTemplate::FILENAME, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    public function store(Request $request, Story $story)
    {
        abort_unless($this->isOwner($request, $story), 403, 'You do not own this story.');
        $data = $this->validated($request);

        $chapter = DB::transaction(function () use ($story, $data) {
            $data['chapter_number'] = ($story->chapters()->lockForUpdate()->max('chapter_number') ?? 0) + 1;

            return $story->chapters()->create($data);
        });
        $story->touch();

        return response()->json($this->savedResponse($story, $chapter), 201);
    }

    public function update(Request $request, Story $story, Chapter $chapter)
    {
        abort_unless($this->isOwner($request, $story), 403, 'You do not own this story.');
        abort_unless($chapter->story_id === $story->id, 404);

        $chapter->update($this->validated($request));
        $story->touch();

        return response()->json($this->savedResponse($story, $chapter->fresh()));
    }

    public function destroy(Request $request, Story $story, Chapter $chapter)
    {
        abort_unless($this->isOwner($request, $story), 403, 'You do not own this story.');
        abort_unless($chapter->story_id === $story->id, 404);

        $chapter->delete();
        self::renumber($story);

        return response()->json(['message' => 'Chapter deleted']);
    }

    /** Keep chapter numbers contiguous: 1, 2, 3... */
    public static function renumber(Story $story): void
    {
        $story->chapters()->get()->each(function (Chapter $c, int $i) {
            if ($c->chapter_number !== $i + 1) {
                $c->update(['chapter_number' => $i + 1]);
            }
        });
    }

    /**
     * Drafts need a title in at least one language. Publishing needs at least one
     * language with both a title and content, and no half-finished language.
     */
    private function validated(Request $request): array
    {
        $validator = validator($request->all(), [
            'title_en' => ['nullable', 'string', 'max:200'],
            'title_si' => ['nullable', 'string', 'max:200'],
            'content_en' => ['nullable', 'string', 'max:1000000'],
            'content_si' => ['nullable', 'string', 'max:1000000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        $validator->after(function (Validator $v) use ($request) {
            $data = $request->all();
            $hasTitle = fn ($l) => filled($data["title_{$l}"] ?? null);
            $hasContent = fn ($l) => ! HtmlSanitizer::isBlank($data["content_{$l}"] ?? null);

            if (! $hasTitle('en') && ! $hasTitle('si')) {
                $v->errors()->add('title', 'Give this chapter a title (English or Sinhala).');
            }
            if (($data['status'] ?? null) !== 'published') {
                return;
            }

            $complete = array_filter(Chapter::LANGUAGES, fn ($l) => $hasTitle($l) && $hasContent($l));
            if (! $complete) {
                $v->errors()->add('content', 'To publish, add a title and chapter content in English, Sinhala, or both.');

                return;
            }
            foreach (Chapter::LANGUAGES as $l) {
                if ($hasTitle($l) !== $hasContent($l)) {
                    $name = $l === 'en' ? 'English' : 'Sinhala';
                    $v->errors()->add("content_{$l}", "The {$name} version needs both a title and content, or leave both empty.");
                }
            }
        });

        $data = $validator->validate();

        foreach (['title_en', 'title_si'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }
        foreach (['content_en', 'content_si'] as $field) {
            $data[$field] = HtmlSanitizer::clean($data[$field] ?? null);
        }

        return $data;
    }

    private function savedResponse(Story $story, Chapter $chapter): array
    {
        return [
            'chapter' => $chapter->toReaderArray(),
            'message' => $chapter->status === 'published' ? 'Chapter published!' : 'Draft saved.',
            'urls' => [
                'view' => route('chapters.show', [$story, $chapter]),
                'edit' => route('writer.chapters.edit', [$story, $chapter]),
            ],
        ];
    }

    private function siblings(Story $story, bool $isOwner)
    {
        return ($isOwner ? $story->chapters() : $story->publishedChapters())
            ->get(['id', 'title', 'title_en', 'title_si', 'chapter_number', 'status'])
            ->values();
    }

    private function isOwner(Request $request, Story $story): bool
    {
        $user = $request->user('sanctum') ?? $request->user();

        return $user && $user->id === $story->user_id;
    }
}
