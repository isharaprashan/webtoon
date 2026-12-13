<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Chapter;
use App\Models\Story;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BilingualChapterTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Story $story;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->author()->create();
        $this->story = $this->author->stories()->create([
            'title_en' => 'Monsoon Letters',
            'summary_en' => 'Letters across the island.',
            'category_id' => Category::first()->id,
            'status' => 'published',
        ]);
    }

    private function url(string $suffix = ''): string
    {
        return "/api/stories/{$this->story->slug}/chapters{$suffix}";
    }

    public function test_chapter_image_upload_stores_in_chapters_folder(): void
    {
        $res = $this->actingAs($this->author)->postJson('/api/upload-image', [
            'image' => UploadedFile::fake()->image('scene.webp', 1200, 800),
            'folder' => 'chapters',
        ])->assertCreated()->assertJsonPath('success', true);

        $path = $res->json('path');
        $this->assertMatchesRegularExpression('~^uploads/chapters/'.$this->author->id.'_[0-9]+_[a-z0-9]{8}\.webp$~', $path);
        $this->assertFileExists($this->uploadedFile($path));
        $this->assertSame('http://localhost/'.$path, $res->json('url'));
        $this->assertSame([1200, 800], [$res->json('width'), $res->json('height')]);
    }

    public function test_chapter_image_upload_validates_type_size_and_auth(): void
    {
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('a.png'), 'folder' => 'chapters'])->assertUnauthorized();

        $this->actingAs($this->author);
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'folder' => 'chapters'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('big.jpg')->size(5121), 'folder' => 'chapters'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('anim.gif'), 'folder' => 'chapters'])->assertCreated();
    }

    public function test_sinhala_only_chapter_can_be_drafted_then_published(): void
    {
        $this->actingAs($this->author)
            ->postJson($this->url(), ['title_si' => 'පළමු ලිපිය', 'status' => 'draft'])
            ->assertCreated()
            ->assertJsonPath('chapter.chapter_number', 1)
            ->assertJsonPath('chapter.status', 'draft');

        $chapter = $this->story->chapters()->firstOrFail();
        $this->assertSame('පළමු ලිපිය', $chapter->title);

        $this->putJson($this->url("/{$chapter->id}"), [
            'title_si' => 'පළමු ලිපිය',
            'content_si' => '<p>වැස්ස වැටෙනවා.</p>',
            'status' => 'published',
        ])->assertOk()->assertJsonPath('chapter.languages', ['si']);

        $this->assertNotNull($chapter->fresh()->published_at);
    }

    public function test_publish_rules(): void
    {
        $this->actingAs($this->author);

        $this->postJson($this->url(), ['status' => 'draft'])->assertJsonValidationErrors('title');
        $this->postJson($this->url(), ['title_en' => 'Empty', 'status' => 'published'])->assertJsonValidationErrors('content');
        $this->postJson($this->url(), [
            'title_en' => 'One', 'content_en' => '<p>Text</p>',
            'title_si' => 'එක', 'content_si' => '<p> </p>',
            'status' => 'published',
        ])->assertJsonValidationErrors('content_si');

        $this->assertSame(0, Chapter::count());
    }

    public function test_chapters_are_numbered_and_renumbered(): void
    {
        $this->actingAs($this->author);
        foreach (['One', 'Two', 'Three'] as $t) {
            $this->postJson($this->url(), ['title_en' => $t, 'content_en' => "<p>{$t}</p>", 'status' => 'published'])->assertCreated();
        }
        $this->assertSame([1, 2, 3], $this->story->chapters()->pluck('chapter_number')->all());

        $second = $this->story->chapters()->where('chapter_number', 2)->first();
        $this->deleteJson($this->url("/{$second->id}"))->assertOk();
        $this->assertSame(['One' => 1, 'Three' => 2], $this->story->chapters()->pluck('chapter_number', 'title_en')->all());
    }

    public function test_rich_formatting_and_resized_images_survive_sanitizing(): void
    {
        $html = '<h1 style="text-align: center">Title</h1>'
            .'<p><span style="color: #dc2626; font-family: Noto Serif Sinhala, serif; font-size: 1.5em">styled</span>'
            .'<mark data-color="#fef08a" style="background-color: #fef08a; color: inherit">marked</mark></p><hr>'
            .'<img src="http://localhost/uploads/chapters/1_1734000000_abcd1234.png" width="420" height="236" data-align="right" style="width: 420px; height: auto">';

        $clean = HtmlSanitizer::clean($html);
        $this->assertStringContainsString('<h1 style="text-align: center">', $clean);
        $this->assertStringContainsString('color: #dc2626', $clean);
        $this->assertStringContainsString('font-size: 1.5em', $clean);
        $this->assertStringContainsString('<mark data-color="#fef08a" style="background-color: #fef08a; color: inherit">', $clean);
        $this->assertStringContainsString('src="/uploads/chapters/1_1734000000_abcd1234.png" width="420" height="236" data-align="right" style="width: 420px; height: auto"', $clean);
        $this->assertStringContainsString('<hr>', $clean);

        $evil = HtmlSanitizer::clean(
            '<span style="color: red; background: url(javascript:x); position: fixed">a</span>'
            .'<span style="font-family: Comic Sans MS">b</span>'
            .'<img src="https://evil.example/x.png" width="99999">'
            .'<img src="/storage/chapters/1_a.png" data-align="top" onerror="alert(1)">'
        );
        $this->assertStringNotContainsString('url(', $evil);
        $this->assertStringNotContainsString('position', $evil);
        $this->assertStringNotContainsString('Comic', $evil);
        $this->assertStringNotContainsString('evil.example', $evil);
        $this->assertStringNotContainsString('onerror', $evil);
        $this->assertStringNotContainsString('data-align', $evil);

        $wrapped = HtmlSanitizer::clean(
            '<figure class="toon-figure toon-figure-left evil-class" data-align="left" style="width: 320px">'
            .'<img src="/uploads/chapters/1_1734000000_abcd1234.png" width="320" data-align="left">'
            .'<figcaption class="toon-figcaption bad">Morning mist</figcaption>'
            .'</figure>'
            .'<figure class="toon-figure toon-figure-full" data-align="full">'
            .'<img src="/uploads/chapters/1_1734000000_abcd1234.png" data-align="full">'
            .'</figure>'
        );
        $this->assertStringContainsString('<figure class="toon-figure toon-figure-left" data-align="left" style="width: 320px">', $wrapped);
        $this->assertStringContainsString('<figcaption class="toon-figcaption">Morning mist</figcaption>', $wrapped);
        $this->assertStringContainsString('<figure class="toon-figure toon-figure-full" data-align="full">', $wrapped);
        $this->assertStringNotContainsString('evil-class', $wrapped);
        $this->assertStringNotContainsString('bad', $wrapped);
    }

    public function test_reader_page_counts_views_and_shows_both_languages(): void
    {
        $chapter = $this->story->chapters()->create([
            'title_en' => 'The Harbour', 'content_en' => '<p>Boats at dawn.</p>',
            'title_si' => 'වරාය', 'content_si' => '<p>අලුයම බෝට්ටු.</p>',
            'chapter_number' => 1, 'status' => 'published',
        ]);

        $this->get("/stories/{$this->story->slug}/chapters/{$chapter->id}")
            ->assertOk()
            ->assertSee('The Harbour')
            ->assertSee('chapter-reader-root', false)
            ->assertSee('වරාය');
        $this->assertSame(1, $chapter->fresh()->views_count);

        $this->actingAs($this->author)->get("/stories/{$this->story->slug}/chapters/{$chapter->id}")->assertOk();
        $this->assertSame(1, $chapter->fresh()->views_count);

        $this->getJson($this->url("/{$chapter->id}"))->assertOk()->assertJsonPath('chapter.languages', ['en', 'si']);
    }

    public function test_only_the_author_can_write_and_drafts_stay_hidden(): void
    {
        $chapter = $this->story->chapters()->create(['title_en' => 'Secret', 'chapter_number' => 1, 'status' => 'draft']);
        $other = User::factory()->author()->create();

        $this->actingAs($other)->get("/writer/stories/{$this->story->slug}/chapters/create")->assertForbidden();
        $this->actingAs($other)->putJson($this->url("/{$chapter->id}"), ['title_en' => 'Hacked', 'status' => 'draft'])->assertForbidden();
        $this->actingAs($other)->get("/stories/{$this->story->slug}/chapters/{$chapter->id}")->assertNotFound();

        $this->actingAs($this->author)->get("/writer/stories/{$this->story->slug}/chapters/{$chapter->id}/edit")
            ->assertOk()->assertSee('chapter-editor-root', false);
    }

    public function test_create_page_is_details_only_and_manage_page_lists_chapters(): void
    {
        $this->actingAs($this->author)->get('/writer/stories/create')
            ->assertOk()->assertSee('studio-root', false)->assertDontSee('chapter-editor-root', false);

        $this->story->chapters()->create(['title_en' => 'Opening', 'chapter_number' => 1, 'status' => 'draft']);

        $props = $this->actingAs($this->author)->get("/writer/stories/{$this->story->slug}/edit")->assertOk()->viewData('studioProps');
        $this->assertSame('Opening', $props['chapters'][0]['title_en']);
        $this->assertStringEndsWith("/writer/stories/{$this->story->slug}/chapters/create", $props['urls']['addChapter']);
        $this->assertArrayNotHasKey('content_en', $props['story']);
    }

    public function test_story_page_links_to_the_first_published_chapter(): void
    {
        $this->story->chapters()->create(['title_en' => 'Draft one', 'chapter_number' => 1, 'status' => 'draft']);
        $published = $this->story->chapters()->create(['title_en' => 'Live', 'content_en' => '<p>x</p>', 'chapter_number' => 2, 'status' => 'published']);

        $props = $this->get("/stories/{$this->story->slug}")->assertOk()->viewData('readerProps');
        $this->assertSame(1, $props['chapterCount']);
        $this->assertStringEndsWith("/chapters/{$published->id}", $props['urls']['firstChapter']);
    }

    public function test_single_language_chapters_publish_and_show_language_badges(): void
    {
        $this->actingAs($this->author);
        $this->postJson($this->url(), ['title_en' => 'English only', 'content_en' => '<p>Hello</p>', 'status' => 'published'])
            ->assertCreated()->assertJsonPath('chapter.languages', ['en']);
        $this->postJson($this->url(), ['title_si' => 'සිංහල පමණයි', 'content_si' => '<p>ආයුබෝවන්</p>', 'status' => 'published'])
            ->assertCreated()->assertJsonPath('chapter.languages', ['si']);
        $this->postJson($this->url(), [
            'title_en' => 'Both', 'content_en' => '<p>Hi</p>', 'title_si' => 'දෙකම', 'content_si' => '<p>හායි</p>', 'status' => 'published',
        ])->assertCreated()->assertJsonPath('chapter.languages', ['en', 'si']);

        $this->assertSame(['EN', 'සිංහල', 'සිං | EN'], $this->story->chapters()->get()->map->language_badge->all());

        $this->get("/stories/{$this->story->slug}")->assertOk()
            ->assertSee('tl-lang-badge', false)->assertSee('සිං | EN');

        $props = $this->get("/writer/stories/{$this->story->slug}/edit")->viewData('studioProps');
        $this->assertSame(['si'], $props['chapters'][1]['languages']);
    }

    public function test_sinhala_is_the_default_server_rendered_language(): void
    {
        $chapter = $this->story->chapters()->create([
            'title_en' => 'The Harbour', 'content_en' => '<p>Boats at dawn.</p>',
            'title_si' => 'වරාය', 'content_si' => '<p>අලුයම බෝට්ටු.</p>',
            'chapter_number' => 1, 'status' => 'published',
        ]);

        $this->get("/stories/{$this->story->slug}/chapters/{$chapter->id}")
            ->assertOk()->assertSee('<div class="tl-story-body" lang="si"><p>අලුයම බෝට්ටු.</p></div>', false);
    }
}
