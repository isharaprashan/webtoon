<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * "Continue with Google". Uses the same session login as the email/password form,
 * so readers, authors and the Sanctum-backed React islands all work unchanged.
 */
class GoogleAuthController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): RedirectResponse|SymfonyRedirect
    {
        if (! static::enabled()) {
            return $this->fail('Google sign-in is not available right now. Please use your email and password.');
        }

        // Keep "?return=/stories/..." working, just like the login form.
        $return = (string) $request->query('return');
        if (str_starts_with($return, '/') && ! str_starts_with($return, '//')) {
            $request->session()->put('url.intended', url($return));
        }

        // Standard (stateful) flow: Socialite stores a random `state` in the session and checks it on return.
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! static::enabled()) {
            return $this->fail('Google sign-in is not available right now. Please use your email and password.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->fail('Google sign-in was cancelled. You can try again or log in with your email.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google sign-in failed: '.$e->getMessage());

            return $this->fail('We could not sign you in with Google. Please try again.');
        }

        $email = Str::lower(trim((string) $google->getEmail()));
        $googleId = (string) $google->getId();

        if ($googleId === '' || $email === '') {
            return $this->fail('Your Google account did not share an email address, so we could not sign you in.');
        }

        $user = User::where('google_id', $googleId)->first();
        $created = false;

        if (! $user) {
            // Only link an existing account by email when Google has verified that address.
            if (! $this->emailVerified($google)) {
                return $this->fail('Please verify your email address with Google first, then try again.');
            }

            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user && filled($user->google_id)) {
                return $this->fail('This email is already linked to a different Google account.');
            }

            if (! $user) {
                $user = $this->createUser($google, $email);
                $created = true;
            }
        }

        if ($user->isBanned()) {
            return $this->fail('This account has been suspended. Please contact the site team.');
        }

        $user->forceFill(array_filter([
            'google_id' => $user->google_id ?: $googleId,
            'avatar' => $user->avatar ?: $this->avatarFrom($google),
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]))->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($created) {
            $request->session()->forget('url.intended');

            return redirect()->route('profile')
                ->with('success', 'Welcome to ToonLanka, '.$user->name.'! Save stories to your library, follow authors, or join as an author to start writing.');
        }

        return redirect()->intended($user->is_author ? route('writer.dashboard') : route('home'))
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    private function createUser(SocialUser $google, string $email): User
    {
        $name = Str::limit(trim((string) ($google->getName() ?: $google->getNickname() ?: Str::before($email, '@'))), 100, '');

        $user = User::create([
            'name' => $name,
            'username' => $this->uniqueUsername($name, $email),
            'email' => $email,
            'password' => null,
        ]);
        // New Google accounts start as readers; is_author stays false.
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /** "Nimal Perera" / nimal.p@gmail.com -> "nimal_perera", "nimal_perera2", ... (3-30 letters, numbers, underscores). */
    private function uniqueUsername(string $name, string $email): string
    {
        $base = Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value();
        if (strlen($base) < 3) {
            $base = Str::of(Str::before($email, '@'))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value();
        }
        if (strlen($base) < 3) {
            $base = 'reader';
        }
        $base = substr($base, 0, 24);

        $candidate = $base;
        for ($i = 2; User::where('username', $candidate)->exists(); $i++) {
            $candidate = $i < 50 ? $base.$i : $base.'_'.Str::lower(Str::random(4));
        }

        return $candidate;
    }

    private function emailVerified(SocialUser $google): bool
    {
        $raw = method_exists($google, 'getRaw') ? $google->getRaw() : (array) ($google->user ?? []);
        $flag = $raw['email_verified'] ?? $raw['verified_email'] ?? false;

        return $flag === true || $flag === 'true' || $flag === 1;
    }

    private function avatarFrom(SocialUser $google): ?string
    {
        $url = (string) $google->getAvatar();

        return str_starts_with($url, 'https://') && strlen($url) <= 500 ? $url : null;
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }
}
