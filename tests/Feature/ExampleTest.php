<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Story;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_browse_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Toon');
        $this->get('/browse')->assertOk()->assertSee('Explore Stories');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_writer_can_create_story_and_publish_chapter(): void
    {
        $user = User::factory()->author()->create();

        $this->actingAs($user)
            ->postJson('/api/stories', [
                'title_en' => 'Skyline Shadows',
                'summary_en' => 'A thrilling mystery across Colombo rooftops.',
                'category_id' => Category::where('name', 'Mystery')->value('id'),
                'status' => 'published',
            ])
            ->assertCreated();

        $story = Story::firstOrFail();

        $this->actingAs($user)
            ->postJson("/api/stories/{$story->slug}/chapters", [
                'title_en' => 'The Rooftop Clue',
                'content_en' => '<p>First paragraph of the story.</p><p>Second paragraph.</p>',
                'status' => 'published',
            ])
            ->assertCreated();

        $chapter = $story->chapters()->firstOrFail();

        $this->get("/stories/{$story->slug}")
            ->assertOk()
            ->assertSee('Skyline Shadows')
            ->assertSee('The Rooftop Clue');

        $this->get("/stories/{$story->slug}/chapters/{$chapter->id}")
            ->assertOk()
            ->assertSee('The Rooftop Clue')
            ->assertSee('First paragraph of the story.');
    }
}
