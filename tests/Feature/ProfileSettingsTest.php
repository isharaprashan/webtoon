<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_and_profile_api(): void
    {
        $user = User::factory()->create(['username' => 'ishara_p', 'bio' => 'Hi']);

        $this->get('/profile/settings')->assertRedirect('/login');
        $this->getJson('/api/profile')->assertUnauthorized();

        $this->actingAs($user)->get('/profile/settings')->assertOk()->assertSee('profile-settings-root', false)->assertSee('Account Settings');
        $this->getJson('/api/profile')->assertOk()
            ->assertJsonPath('user.username', 'ishara_p')
            ->assertJsonPath('user.has_password', true)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonMissingPath('user.password');

        $google = User::factory()->create(['password' => null, 'google_id' => 'g1']);
        $this->actingAs($google)->getJson('/api/profile')->assertJsonPath('user.has_password', false)->assertJsonPath('user.google_linked', true);
    }

    public function test_update_profile_details_and_username_rules(): void
    {
        $user = User::factory()->create(['username' => 'old-name']);
        User::factory()->create(['username' => 'Taken_One']);
        $this->actingAs($user);

        // Unchanged legacy username (with "-") is still accepted.
        $this->postJson('/api/profile/update', ['name' => 'Ishara', 'username' => 'old-name', 'bio' => ''])->assertOk();

        $this->getJson('/api/profile/username-check?username=taken_one')->assertJson(['available' => false]);
        $this->getJson('/api/profile/username-check?username=fresh_name')->assertJson(['available' => true]);

        $this->postJson('/api/profile/update', ['name' => 'Ishara', 'username' => 'taken_one'])->assertJsonValidationErrors('username');
        $this->postJson('/api/profile/update', ['name' => 'Ishara', 'username' => 'has space'])->assertJsonValidationErrors('username');
        $this->postJson('/api/profile/update', ['name' => 'Ishara', 'username' => 'a-b-c'])->assertJsonValidationErrors('username');
        $this->postJson('/api/profile/update', ['name' => '', 'username' => 'ok_name'])->assertJsonValidationErrors('name');
        $this->postJson('/api/profile/update', ['name' => 'Ok', 'username' => 'ok_name', 'bio' => str_repeat('a', 501)])->assertJsonValidationErrors('bio');

        $this->postJson('/api/profile/update', ['name' => 'Ishara P', 'username' => 'ishara_p', 'bio' => '  Loves Galle stories  '])
            ->assertOk()->assertJsonPath('user.username', 'ishara_p')->assertJsonPath('user.bio', 'Loves Galle stories');
        $this->assertSame('Ishara P', $user->fresh()->name);
    }

    public function test_avatar_upload_replace_and_remove(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $base = ['name' => $user->name, 'username' => $user->username];
        $upload = fn (string $name) => $this->postJson('/api/upload-image', [
            'image' => UploadedFile::fake()->image($name, 200, 200), 'folder' => 'avatars',
        ])->assertCreated()->json('path');

        // Step 1 upload, step 2 plain JSON with the path.
        $first = $upload('me.png');
        $this->assertMatchesRegularExpression('#^uploads/avatars/'.$user->id.'_[0-9]+_[a-z0-9]{8}\.png$#', $first);
        $this->postJson('/api/profile/update', $base + ['avatar' => $first])->assertOk()
            ->assertJsonPath('user.avatar', $first)
            ->assertJsonPath('user.avatar_url', 'http://localhost/'.$first);

        // Replacing deletes the old file.
        $second = $upload('me.jpg');
        $this->postJson('/api/profile/update', $base + ['avatar' => $second])->assertOk();
        $this->assertFileDoesNotExist($this->uploadedFile($first));
        $this->assertFileExists($this->uploadedFile($second));

        // Someone else's upload, a made-up path or an outside URL is refused.
        $other = User::factory()->create();
        $theirs = $this->actingAs($other)->postJson('/api/upload-image', ['image' => UploadedFile::fake()->image('x.png'), 'folder' => 'avatars'])->json('path');
        $this->actingAs($user);
        foreach ([$theirs, 'uploads/avatars/'.$user->id.'_1_aaaaaaaa.png', 'https://evil.example/x.png', '../.env'] as $bad) {
            $this->postJson('/api/profile/update', $base + ['avatar' => $bad])->assertJsonValidationErrors('avatar');
        }
        $this->assertSame($second, $user->fresh()->avatar);

        // Remove.
        $this->postJson('/api/profile/update', $base + ['avatar' => null])->assertOk()->assertJsonPath('user.avatar_url', null);
        $this->assertFileDoesNotExist($this->uploadedFile($second));
    }

    public function test_removing_a_google_picture_keeps_no_file_work(): void
    {
        $user = User::factory()->create(['avatar' => 'https://lh3.googleusercontent.com/a/x']);
        $this->actingAs($user)->postJson('/api/profile/update', ['name' => $user->name, 'username' => $user->username, 'remove_avatar' => true])
            ->assertOk()->assertJsonPath('user.avatar_url', null);
    }

    public function test_change_password_needs_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user);

        $this->postJson('/api/profile/password', ['new_password' => 'new-password1', 'new_password_confirmation' => 'new-password1'])
            ->assertJsonValidationErrors('current_password');
        $this->postJson('/api/profile/password', ['current_password' => 'wrong', 'new_password' => 'new-password1', 'new_password_confirmation' => 'new-password1'])
            ->assertJsonValidationErrors('current_password');
        $this->postJson('/api/profile/password', ['current_password' => 'old-password', 'new_password' => 'short', 'new_password_confirmation' => 'short'])
            ->assertJsonValidationErrors('new_password');
        $this->postJson('/api/profile/password', ['current_password' => 'old-password', 'new_password' => 'new-password1', 'new_password_confirmation' => 'different1'])
            ->assertJsonValidationErrors('new_password');

        $user->createToken('phone');
        $this->postJson('/api/profile/password', ['current_password' => 'old-password', 'new_password' => 'new-password1', 'new_password_confirmation' => 'new-password1'])
            ->assertOk();
        $this->assertTrue(Hash::check('new-password1', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_google_users_can_set_a_first_password_without_a_current_one(): void
    {
        $user = User::factory()->create(['password' => null, 'google_id' => 'g1', 'username' => 'gina']);
        $this->actingAs($user)->postJson('/api/profile/password', ['new_password' => 'first-password', 'new_password_confirmation' => 'first-password'])
            ->assertOk()->assertJsonPath('user.has_password', true);

        auth()->guard('web')->logout();
        $this->post('/login', ['login' => 'gina', 'password' => 'first-password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_delete_account_requires_confirmation_and_cleans_up(): void
    {
        Storage::fake('public');
        $author = User::factory()->author()->create(['password' => 'secret-pass', 'avatar' => 'avatars/AUTHOR.png']);
        $author->update(['avatar' => "avatars/{$author->id}_abc.png"]);
        Storage::disk('public')->put("avatars/{$author->id}_abc.png", 'x');
        Storage::disk('public')->put("stories/{$author->id}_cover.jpg", 'x');
        Storage::disk('public')->put("chapters/{$author->id}_pic.png", 'x');
        Storage::disk('public')->put('chapters/999_other.png', 'x');
        $newCover = \App\Support\Uploads::storeBytes('x', 'covers', $author->id, 'png');
        $otherCover = \App\Support\Uploads::storeBytes('x', 'covers', 999, 'png');

        $story = $author->stories()->create(['title_en' => 'Kite Story', 'status' => 'published']);
        $reader = User::factory()->create();
        $reader->favorites()->attach($story);
        $author->following()->attach(User::factory()->author()->create());
        Comment::create(['user_id' => $author->id, 'story_id' => $story->id, 'body' => 'Nice']);
        $author->createToken('app');

        $this->actingAs($author);
        $this->deleteJson('/api/profile/delete', ['confirm' => 'delete', 'password' => 'secret-pass'])->assertJsonValidationErrors('confirm');
        $this->deleteJson('/api/profile/delete', ['confirm' => 'DELETE', 'password' => 'wrong'])->assertJsonValidationErrors('password');
        $this->deleteJson('/api/profile/delete', ['confirm' => 'DELETE'])->assertJsonValidationErrors('password');
        $this->assertModelExists($author);

        $this->deleteJson('/api/profile/delete', ['confirm' => 'DELETE', 'password' => 'secret-pass'])
            ->assertOk()->assertJsonPath('redirect', route('home'));

        $this->assertModelMissing($author);
        $this->assertModelMissing($story);
        $this->assertDatabaseMissing('comments', ['user_id' => $author->id]);
        $this->assertDatabaseMissing('favorites', ['story_id' => $story->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $author->id]);
        Storage::disk('public')->assertMissing("avatars/{$author->id}_abc.png");
        $this->assertFileDoesNotExist($this->uploadedFile($newCover));
        $this->assertFileExists($this->uploadedFile($otherCover));
        Storage::disk('public')->assertMissing("stories/{$author->id}_cover.jpg");
        Storage::disk('public')->assertMissing("chapters/{$author->id}_pic.png");
        Storage::disk('public')->assertExists('chapters/999_other.png');
        $this->assertModelExists($reader);
    }

    public function test_google_user_deletes_with_just_the_word_delete_and_admins_cannot(): void
    {
        $google = User::factory()->create(['password' => null, 'google_id' => 'g1']);
        $this->actingAs($google)->deleteJson('/api/profile/delete', ['confirm' => 'DELETE'])->assertOk();
        $this->assertModelMissing($google);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->deleteJson('/api/profile/delete', ['confirm' => 'DELETE', 'password' => 'password'])->assertForbidden();
        $this->assertModelExists($admin);
    }

    public function test_comments_and_author_cards_include_the_avatar(): void
    {
        $author = User::factory()->author()->create(['avatar' => 'https://lh3.googleusercontent.com/a/pic']);
        $story = $author->stories()->create(['title_en' => 'Kite Story', 'status' => 'published']);
        Comment::create(['user_id' => $author->id, 'story_id' => $story->id, 'body' => 'Thanks for reading']);

        $this->getJson("/api/stories/{$story->slug}/comments")->assertOk()
            ->assertJsonPath('data.0.user.avatar_url', 'https://lh3.googleusercontent.com/a/pic');
        $this->get(route('stories.show', $story))->assertOk()->assertSee('lh3.googleusercontent.com/a/pic', false);
    }
}
