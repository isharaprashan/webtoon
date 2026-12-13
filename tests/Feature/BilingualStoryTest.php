<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Story;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BilingualStoryTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title_en' => 'The Lighthouse',
            'title_si' => null,
            'summary_en' => 'A short hook.',
            'summary_si' => null,
            'category_id' => Category::first()->id,
            'tags' => 'sea, galle, Sea',
            'cover_image' => null,
            'status' => 'published',
        ], $overrides);
    }

    public function test_image_upload_stores_file_and_returns_public_url(): void
    {
        $user = User::factory()->author()->create();

        $res = $this->actingAs($user)->postJson('/api/upload-image', [
            'image' => UploadedFile::fake()->image('cover.png', 1600, 900),
            'folder' => 'covers',
        ])->assertCreated();

        $path = $res->json('path');
        $this->assertMatchesRegularExpression('~^uploads/covers/'.$user->id.'_[0-9]+_[a-z0-9]{8}\.png$~', $path);
        $this->assertFileExists($this->uploadedFile($path));
        $this->assertSame('http://localhost/'.$path, $res->json('url'));
    }

    public function test_image_upload_rejects_wrong_type_large_files_and_guests(): void
    {
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('a.png'), 'folder' => 'covers'])->assertUnauthorized();

        $user = User::factory()->author()->create();
        $this->actingAs($user);

        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->create('a.svg', 2, 'image/svg+xml'), 'folder' => 'covers'])
            ->assertStatus(422)->assertJsonValidationErrors('image');
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('huge.jpg')->size(6000), 'folder' => 'covers'])
            ->assertStatus(422)->assertJsonValidationErrors('image');
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('a.png'), 'folder' => '../etc'])
            ->assertStatus(422)->assertJsonValidationErrors('folder');
    }

    public function test_upload_folders_need_the_right_account(): void
    {
        $reader = User::factory()->create();
        $this->actingAs($reader);

        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('me.png'), 'folder' => 'avatars'])->assertCreated();
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('c.png'), 'folder' => 'covers'])->assertForbidden();
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('c.png'), 'folder' => 'chapters'])->assertForbidden();
        $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('logo.png'), 'folder' => 'site'])->assertForbidden();
    }

    public function test_draft_can_be_saved_in_sinhala_only(): void
    {
        $user = User::factory()->author()->create();

        $res = $this->actingAs($user)->postJson('/api/stories', $this->payload([
            'title_en' => null, 'summary_en' => null,
            'title_si' => 'මරණයේ පොතේ සටහන', 'category_id' => null, 'status' => 'draft',
        ]))->assertCreated();

        $story = Story::find($res->json('story.id'));
        $this->assertSame('draft', $story->status);
        $this->assertSame('මරණයේ පොතේ සටහන', $story->title);
        $this->assertSame('Sinhala', $story->language);
        $this->assertNull($story->published_at);
    }

    public function test_draft_needs_at_least_one_title(): void
    {
        $user = User::factory()->author()->create();

        $this->actingAs($user)->postJson('/api/stories', $this->payload([
            'title_en' => null, 'status' => 'draft',
        ]))->assertStatus(422)->assertJsonValidationErrors('title');
    }

    public function test_publishing_story_details_needs_title_and_category_but_no_content(): void
    {
        $user = User::factory()->author()->create();

        // Story details only: no story body is needed (chapters hold the content).
        $this->actingAs($user)->postJson('/api/stories', $this->payload())->assertCreated();

        $this->actingAs($user)->postJson('/api/stories', $this->payload(['category_id' => null]))
            ->assertStatus(422)->assertJsonValidationErrors('category_id');

        $this->actingAs($user)->postJson('/api/stories', $this->payload(['title_en' => null]))
            ->assertStatus(422)->assertJsonValidationErrors('title');

        // A Sinhala description needs a Sinhala title.
        $this->actingAs($user)->postJson('/api/stories', $this->payload(['summary_si' => 'කෙටි හැඳින්වීමක්']))
            ->assertStatus(422)->assertJsonValidationErrors('title_si');

        // Story content fields are no longer stored on the story.
        $res = $this->actingAs($user)->postJson('/api/stories', $this->payload(['content_en' => '<p>ignored</p>']))->assertCreated();
        $this->assertArrayNotHasKey('content_en', $res->json('story'));
    }

    public function test_publishing_bilingual_story_sets_derived_fields(): void
    {
        $user = User::factory()->author()->create();
        $category = Category::where('name', 'Mystery')->first();

        $res = $this->actingAs($user)->postJson('/api/stories', $this->payload([
            'title_si' => 'ප්‍රදීපාගාරය',
            'summary_si' => 'එක් කාලයක…',
            'category_id' => $category->id,
        ]))->assertCreated();

        $story = Story::find($res->json('story.id'));
        $this->assertSame('published', $story->status);
        $this->assertNotNull($story->published_at);
        $this->assertSame('English & Sinhala', $story->language);
        $this->assertSame('Mystery', $story->genre);
        $this->assertSame(['sea', 'galle'], $story->tags);
        $this->assertSame(['en', 'si'], $res->json('story.languages'));
    }

    public function test_story_html_is_sanitized(): void
    {
        $dirty = '<p style="text-align: center" onclick="x()">Hi<script>alert(1)</script></p>'
            .'<a href="javascript:alert(1)">bad</a><a href="https://example.com">ok</a>'
            .'<img src="https://evil.test/x.png" onerror="alert(1)">'
            .'<img src="http://127.0.0.1:8000/storage/stories/1_abc.jpg" alt="mine">'
            .'<img src="https://toonlanka.test/uploads/covers/1_1734000000_abcd1234.gif" alt="new">'
            .'<iframe src="https://evil.test"></iframe><div><h2>Title</h2></div>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<p style="text-align: center">Hi</p>', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('evil.test', $clean);
        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringContainsString('href="https://example.com" target="_blank" rel="noopener noreferrer nofollow"', $clean);
        $this->assertStringContainsString('src="/storage/stories/1_abc.jpg"', $clean);
        $this->assertStringContainsString('src="/uploads/covers/1_1734000000_abcd1234.gif"', $clean);
        $this->assertStringContainsString('<h2>Title</h2>', $clean);
        $this->assertSame('<p>සිංහල පාඨය</p>', HtmlSanitizer::clean('<p>සිංහල පාඨය</p>'));
    }

    public function test_cover_must_be_an_image_the_author_uploaded(): void
    {
        $author = User::factory()->author()->create();
        $other = User::factory()->author()->create();

        $path = $this->actingAs($other)->postJson('/api/upload-image', [
            'image' => UploadedFile::fake()->image('c.jpg'), 'folder' => 'covers',
        ])->json('path');

        $this->actingAs($author)->postJson('/api/stories', $this->payload(['cover_image' => $path]))
            ->assertStatus(422)->assertJsonValidationErrors('cover_image');

        $this->actingAs($author)->postJson('/api/stories', $this->payload(['cover_image' => 'uploads/covers/'.$author->id.'_1_missing0.jpg']))
            ->assertStatus(422)->assertJsonValidationErrors('cover_image');

        $own = $this->actingAs($author)->postJson('/api/upload-image', [
            'image' => UploadedFile::fake()->image('c.jpg'), 'folder' => 'covers',
        ])->json('path');

        $res = $this->actingAs($author)->postJson('/api/stories', $this->payload(['cover_image' => $own]))
            ->assertCreated()->assertJsonPath('story.cover_image', $own)
            ->assertJsonPath('story.cover_url', 'http://localhost/'.$own);

        // Replacing the cover (JSON PUT with the new path) deletes the old file.
        $slug = $res->json('story.slug');
        $second = $this->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('d.jpg'), 'folder' => 'covers'])->json('path');
        $this->putJson("/api/stories/{$slug}", $this->payload(['cover_image' => $second]))->assertOk()->assertJsonPath('story.cover_image', $second);
        $this->assertFileDoesNotExist($this->uploadedFile($own));
        $this->assertFileExists($this->uploadedFile($second));
    }

    public function test_reading_a_story_increments_views_for_readers_but_not_the_author(): void
    {
        $author = User::factory()->author()->create();
        $story = $author->stories()->create($this->payload(['tags' => []]));

        $this->get(route('stories.show', $story))->assertOk()->assertSee('story-reader-root', false);
        $this->assertSame(1, $story->fresh()->views_count);

        $this->getJson("/api/stories/{$story->slug}")->assertOk()->assertJsonPath('story.views_count', 2);

        $this->actingAs($author)->get(route('stories.show', $story))->assertOk();
        $this->assertSame(2, $story->fresh()->views_count);
    }

    public function test_only_the_author_can_open_the_studio_or_update(): void
    {
        $author = User::factory()->author()->create();
        $other = User::factory()->author()->create();
        $story = $author->stories()->create($this->payload(['tags' => []]));

        $this->actingAs($author)->get(route('writer.stories.edit', $story))->assertOk()->assertSee('studio-root', false);
        $this->actingAs($other)->get(route('writer.stories.edit', $story))->assertForbidden();
        $this->actingAs($other)->putJson("/api/stories/{$story->slug}", $this->payload())->assertForbidden();
    }

    public function test_drafts_are_hidden_from_other_readers(): void
    {
        $author = User::factory()->author()->create();
        $story = $author->stories()->create($this->payload(['status' => 'draft', 'tags' => []]));

        $this->get(route('stories.show', $story))->assertNotFound();
        $this->getJson("/api/stories/{$story->slug}")->assertNotFound();
        $this->actingAs($author)->get(route('stories.show', $story))->assertOk();
    }
}
