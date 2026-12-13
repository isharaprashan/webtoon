<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);
    }

    private function fakeGoogle(array $overrides = [], bool $verified = true): void
    {
        $data = array_merge([
            'id' => 'g-123', 'name' => 'Nimal Perera', 'email' => 'nimal@example.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/photo',
        ], $overrides);

        $user = (new SocialiteUser)->setRaw(['sub' => $data['id'], 'email_verified' => $verified])->map($data);

        Socialite::shouldReceive('driver->user')->andReturn($user);
    }

    public function test_login_and_register_pages_show_the_google_button(): void
    {
        $this->get('/login')->assertOk()->assertSee('Continue with Google')->assertSee('auth/google/redirect', false)->assertSee('OR');
        $this->get('/register')->assertOk()->assertSee('Sign up with Google');
    }

    public function test_redirect_sends_the_reader_to_google_with_state_and_keeps_the_return_path(): void
    {
        $response = $this->get('/auth/google/redirect?return=/stories/abc');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $location);
        $this->assertStringContainsString('state=', $location);
        $this->assertStringContainsString(urlencode(url('/auth/google/callback')), $location);
        $this->assertSame(url('/stories/abc'), session('url.intended'));
    }

    public function test_new_google_user_is_created_as_a_reader_and_logged_in(): void
    {
        $this->fakeGoogle();

        $this->get('/auth/google/callback?code=abc&state=xyz')->assertRedirect(route('profile'));

        $user = User::where('email', 'nimal@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-123', $user->google_id);
        $this->assertSame('nimal_perera', $user->username);
        $this->assertNull($user->getAuthPassword());
        $this->assertFalse($user->is_author);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('https://lh3.googleusercontent.com/a/photo', $user->avatar_url);

        $this->get('/profile')->assertOk()->assertSee('lh3.googleusercontent.com/a/photo', false);
    }

    public function test_usernames_stay_unique(): void
    {
        User::factory()->create(['username' => 'nimal_perera']);
        $this->fakeGoogle();

        $this->get('/auth/google/callback?code=abc');

        $this->assertSame('nimal_perera2', User::where('google_id', 'g-123')->value('username'));
    }

    public function test_existing_account_is_linked_by_verified_email_and_keeps_its_avatar(): void
    {
        $author = User::factory()->author()->create(['email' => 'Nimal@Example.com', 'avatar' => 'https://example.com/mine.jpg']);
        $this->fakeGoogle();

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('writer.dashboard'));

        $this->assertAuthenticatedAs($author);
        $author->refresh();
        $this->assertSame('g-123', $author->google_id);
        $this->assertSame('https://example.com/mine.jpg', $author->avatar);
        $this->assertSame(1, User::count());

        // Signing in again finds the account by google_id even if the Google email changed.
        auth()->logout();
        $this->fakeGoogle(['email' => 'new-address@example.com']);
        $this->get('/auth/google/callback?code=abc');
        $this->assertAuthenticatedAs($author);
    }

    public function test_unverified_email_is_not_linked_to_an_existing_account(): void
    {
        User::factory()->create(['email' => 'nimal@example.com']);
        $this->fakeGoogle([], verified: false);

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull(User::first()->google_id);
    }

    public function test_banned_users_cannot_sign_in_with_google(): void
    {
        User::factory()->create(['email' => 'nimal@example.com', 'status' => 'banned']);
        $this->fakeGoogle();

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('login'))
            ->assertSessionHas('error', 'This account has been suspended. Please contact the site team.');
        $this->assertGuest();
    }

    public function test_cancelled_or_failed_google_sign_in_returns_to_login_with_a_message(): void
    {
        $this->get('/auth/google/callback?error=access_denied')
            ->assertRedirect(route('login'))->assertSessionHas('error', 'Google sign-in was cancelled. You can try again or log in with your email.');

        Socialite::shouldReceive('driver->user')->andThrow(new \Laravel\Socialite\Two\InvalidStateException);
        $this->get('/auth/google/callback?code=abc')
            ->assertRedirect(route('login'))->assertSessionHas('error', 'We could not sign you in with Google. Please try again.');
        $this->assertGuest();
    }

    public function test_google_sign_in_is_disabled_without_credentials(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google/redirect')->assertRedirect(route('login'))->assertSessionHas('error');
    }

    public function test_google_only_accounts_cannot_log_in_with_an_empty_password(): void
    {
        $this->fakeGoogle();
        $this->get('/auth/google/callback?code=abc');
        auth()->logout();

        $this->post('/login', ['login' => 'nimal@example.com', 'password' => 'anything'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
