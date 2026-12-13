<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\SiteSetting;
use App\Models\SiteVisit;
use App\Models\Story;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityAndAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private User $reader;

    private Story $story;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::flush();

        $category = Category::firstOrCreate(['slug' => 'drama'], ['name' => 'Drama']);
        $this->author = User::factory()->author()->create(['name' => 'Kamal Writer']);
        $this->reader = User::factory()->create(['name' => 'Nimali Reader']);
        $this->story = $this->author->stories()->create([
            'title_en' => 'Monsoon Letters', 'title_si' => 'මෝසම් ලිපි', 'category_id' => $category->id, 'status' => 'published',
        ]);
        $this->story->chapters()->create(['title_si' => 'පළමු', 'content_si' => '<p>ආරම්භය</p>', 'chapter_number' => 1, 'status' => 'published']);
    }

    /** Sign in on the separate admin guard without changing the default (reader) guard. */
    private function asAdmin(User $admin): static
    {
        $this->app['auth']->guard('admin')->setUser($admin);

        return $this;
    }

    private function api(string $path): string
    {
        return "/api/stories/{$this->story->slug}{$path}";
    }

    public function test_guests_can_read_and_see_reviews_but_must_log_in_to_engage(): void
    {
        Comment::create(['user_id' => $this->reader->id, 'story_id' => $this->story->id, 'body' => 'Beautiful start!']);

        $this->get("/stories/{$this->story->slug}")->assertOk()
            ->assertSee('story-reviews-root', false)
            ->assertSee('Beautiful start!', false)
            ->assertSee('Save to Favorites');
        $this->getJson($this->api('/comments'))->assertOk()->assertJsonPath('total', 1);

        $this->postJson($this->api('/favorite'))->assertUnauthorized();
        $this->postJson($this->api('/rating'), ['rating' => 5])->assertUnauthorized();
        $this->postJson($this->api('/comments'), ['body' => 'Hi there'])->assertUnauthorized();
        $this->postJson("/api/authors/{$this->author->username}/follow")->assertUnauthorized();
        $this->get('/login?return=/stories/'.$this->story->slug)->assertOk();
        $this->assertStringEndsWith('/stories/'.$this->story->slug, session('url.intended'));
    }

    public function test_readers_save_follow_rate_and_comment(): void
    {
        $this->actingAs($this->reader);

        $this->postJson($this->api('/favorite'))->assertOk()->assertJson(['active' => true, 'count' => 1]);
        $this->get('/profile')->assertOk()->assertSee('Monsoon Letters')->assertSee('Join as an Author');
        $this->postJson($this->api('/favorite'))->assertOk()->assertJson(['active' => false, 'count' => 0]);

        $this->postJson("/api/authors/{$this->author->username}/follow")->assertOk()->assertJson(['active' => true, 'count' => 1]);
        $this->postJson("/api/authors/{$this->reader->username}/follow")->assertNotFound(); // readers have no author page

        $this->postJson($this->api('/rating'), ['rating' => 6])->assertStatus(422);
        $this->postJson($this->api('/rating'), ['rating' => 4])->assertOk()
            ->assertJsonPath('summary.average', 4)->assertJsonPath('summary.count', 1);

        $this->postJson($this->api('/comments'), ['body' => '<b>Loved</b> the rain scenes', 'rating' => 5])->assertCreated()
            ->assertJsonPath('comment.body', 'Loved the rain scenes')
            ->assertJsonPath('comment.rating', 5)
            ->assertJsonPath('summary.average', 5);

        $comment = Comment::first();
        $this->actingAs($this->author)->postJson($this->api('/rating'), ['rating' => 5])->assertStatus(422); // own story
        $this->deleteJson("/api/comments/{$comment->id}")->assertForbidden();
        $this->actingAs($this->reader)->deleteJson("/api/comments/{$comment->id}")->assertOk();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_followers_are_notified_when_an_author_publishes(): void
    {
        $this->reader->following()->attach($this->author->id);

        // New chapter published → notification
        $this->actingAs($this->author)->postJson($this->api('/chapters'), [
            'title_si' => 'දෙවැනි', 'content_si' => '<p>තවත්</p>', 'status' => 'published',
        ])->assertCreated();
        // Drafts and re-saves do not notify
        $this->postJson($this->api('/chapters'), ['title_en' => 'Draft', 'status' => 'draft'])->assertCreated();

        // New story published → notification
        $other = $this->author->stories()->create(['title_en' => 'Second Story', 'category_id' => $this->story->category_id, 'status' => 'draft']);
        $other->update(['status' => 'published']);
        $other->update(['title_en' => 'Second Story (edited)']);

        $this->assertSame(2, $this->reader->notifications()->count());
        $this->assertSame(0, $this->author->notifications()->count());

        $this->actingAs($this->reader);
        $feed = $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 2)->json('items');
        $this->assertStringContainsString('Kamal Writer published', $feed[0]['text']);

        $id = $this->reader->notifications()->where('data', 'like', '%chapter%')->value('id');
        $this->get("/notifications/{$id}/open")->assertRedirect("/stories/{$this->story->slug}/chapters/".$this->story->chapters()->where('chapter_number', 2)->value('id'));
        $this->postJson('/api/notifications/read-all')->assertOk();
        $this->assertSame(0, $this->reader->unreadNotifications()->count());
    }

    public function test_readers_join_as_authors_to_unlock_the_writer_studio(): void
    {
        $this->actingAs($this->reader);
        $this->get('/writer')->assertRedirect(route('profile', ['join' => 1]));
        $this->postJson('/api/stories', ['title_en' => 'Mine'])->assertForbidden();

        $this->post('/profile/author', ['name' => '', 'primary_language' => 'xx'])->assertSessionHasErrors(['name', 'primary_language']);
        $this->post('/profile/author', [
            'name' => 'Nimali Perera', 'bio' => 'Poems & short stories.', 'primary_language' => 'si', 'social_link' => 'https://example.com/nimali',
        ])->assertRedirect(route('writer.dashboard'));

        $this->reader->refresh();
        $this->assertTrue($this->reader->is_author);
        $this->assertSame('Nimali Perera', $this->reader->name);
        $this->get('/writer')->assertOk();
        $this->get('/writer/stories/create')->assertOk();
        $this->get("/authors/{$this->reader->username}")->assertOk()->assertSee('Poems &amp; short stories.', false);
    }

    public function test_new_registrations_start_as_readers(): void
    {
        $this->post('/register', [
            'name' => 'New Person', 'username' => 'newperson', 'email' => 'new@example.com',
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('profile'));

        $this->assertFalse(User::where('username', 'newperson')->first()->is_author);
    }

    public function test_admin_login_is_separate_and_protects_admin_routes(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('username', 'admin')->first();
        $this->assertTrue($admin->is_admin);
        $this->assertNotSame('admin123', $admin->password); // stored hashed

        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk()->assertSee('Admin');

        // A logged-in reader/author is not an admin
        $this->actingAs($this->author)->get('/admin/users')->assertRedirect(route('admin.login'));
        $this->post('/admin/login', ['username' => $this->author->username, 'password' => 'password'])->assertSessionHasErrors('username');

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('username');
        // Goes back to the admin page that was asked for first
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'admin123'])->assertRedirect(url('/admin/users'));

        foreach (['dashboard', 'users', 'stories', 'genres', 'comments', 'settings'] as $page) {
            $this->get("/admin/{$page}")->assertOk();
        }
        $this->getJson('/admin/api/stats')->assertOk()->assertJsonPath('metrics.authors', 1)->assertJsonPath('metrics.stories', 1);

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_admin_moderates_users_stories_and_comments(): void
    {
        $admin = User::factory()->admin()->create();
        $comment = Comment::create(['user_id' => $this->reader->id, 'story_id' => $this->story->id, 'body' => 'spam spam']);

        $this->asAdmin($admin);

        // Verified badge shows on cards, story pages and author pages
        $this->patch("/admin/users/{$this->author->username}/verify")->assertRedirect();
        $this->assertTrue($this->author->fresh()->is_verified);
        $this->get('/')->assertSee('tl-verified', false);
        $this->get("/authors/{$this->author->username}")->assertSee('Verified author');
        $this->patch("/admin/users/{$this->reader->username}/verify")->assertStatus(422); // readers can't be verified

        // Ban: cannot log in, and an existing session is signed out
        $this->patch("/admin/users/{$this->reader->username}/status")->assertRedirect();
        $this->assertSame('banned', $this->reader->fresh()->status);
        $this->post('/login', ['login' => $this->reader->username, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->actingAs($this->reader->fresh())->get('/profile')->assertRedirect(route('login'));

        // Feature → home page; unpublish → hidden
        $this->patch("/admin/stories/{$this->story->slug}/feature")->assertRedirect();
        $this->assertTrue($this->story->fresh()->is_featured);
        $this->get('/')->assertSee('Featured');
        $this->patch("/admin/stories/{$this->story->slug}/status")->assertRedirect();
        $this->assertSame('draft', $this->story->fresh()->status);
        $this->assertFalse($this->story->fresh()->is_featured);
        $this->get("/stories/{$this->story->slug}")->assertNotFound();

        // Comments + genres
        $this->delete("/admin/comments/{$comment->id}")->assertRedirect();
        $this->assertModelMissing($comment);
        $this->post('/admin/genres', ['name' => 'Poetry', 'name_si' => 'කවි'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['name' => 'Poetry', 'slug' => 'poetry']);
        $this->delete('/admin/genres/'.$this->story->category_id)->assertSessionHas('error'); // still has stories

        $this->delete("/admin/stories/{$this->story->slug}")->assertRedirect();
        $this->assertModelMissing($this->story);
    }

    public function test_site_settings_drive_branding_favicon_and_maintenance_mode(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $this->asAdmin($admin);

        $this->get('/')->assertSee('href="'.asset('favicon.svg').'"', false);

        $this->post('/admin/settings', [
            'site_name' => 'Kathandara',
            'tagline' => 'Stories from the island',
            'footer_text' => 'Made in Galle',
            'hero_headline' => 'Read the island tonight',
            'hero_subheadline' => 'Fresh chapters every week.',
            'social_facebook' => 'https://facebook.com/kathandara',
            'favicon_upload' => $icon = $this->postJson('/api/upload-image', [
                'image' => UploadedFile::fake()->image('icon.png', 64, 64), 'folder' => 'site',
            ])->assertCreated()->json('path'),
            'featured' => [$this->story->id],
        ])->assertRedirect()->assertSessionHas('success');

        $settings = SiteSetting::current();
        $this->assertSame($icon, $settings->favicon_path);
        $this->assertFileExists($this->uploadedFile($icon));
        $this->assertSame('http://localhost/'.$icon, $settings->favicon_url);
        $this->assertTrue($this->story->fresh()->is_featured);

        $this->get('/')->assertOk()
            ->assertSee('<title>Kathandara', false)
            ->assertSee('rel="icon" href="'.$settings->favicon_url.'"', false)
            ->assertSee('Made in Galle')
            ->assertSee('Read <span class="text-tl">the island tonight</span>', false)
            ->assertSee('Fresh chapters every week.')
            ->assertSee('https://facebook.com/kathandara', false);

        // Maintenance: visitors get 503, admins still browse
        $this->post('/admin/settings', ['site_name' => 'Kathandara', 'maintenance_mode' => '1'])->assertRedirect();
        $this->get('/')->assertOk();
        auth()->guard('admin')->logout();
        $this->get('/')->assertStatus(503)->assertSee('getting an update');
        $this->getJson('/api/stories')->assertStatus(503);
        $this->get('/admin/login')->assertOk();
    }

    public function test_public_page_visits_are_logged_for_the_dashboard(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 Test Browser')->get('/')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0 Test Browser')->get("/stories/{$this->story->slug}")->assertOk();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk();
        $this->getJson('/api/stories')->assertOk();

        $this->assertSame(2, SiteVisit::count());
        $this->assertSame(1, SiteVisit::distinct()->count('visitor_hash'));
        $this->assertSame(['/', "/stories/{$this->story->slug}"], SiteVisit::orderBy('id')->pluck('path')->all());
    }
}
