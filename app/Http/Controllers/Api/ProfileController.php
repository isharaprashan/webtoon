<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Account settings for every logged-in user (readers and authors). */
class ProfileController extends Controller
{
    public const USERNAME_RULE = 'regex:/^[A-Za-z0-9_]{3,30}$/';

    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toAccountArray()]);
    }

    /** Live "is this username free?" check for the settings form. */
    public function checkUsername(Request $request): JsonResponse
    {
        $username = trim((string) $request->query('username'));
        $message = $this->usernameProblem($username, $request->user());

        return response()->json(['available' => $message === null, 'message' => $message]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string'],
            'bio' => ['nullable', 'string', 'max:500'],
            // Path returned by POST /api/upload-image (folder=avatars); null/"" removes the photo.
            'avatar' => ['nullable', 'string', 'max:500'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [], ['name' => 'display name']);

        $username = trim($data['username']);
        if ($problem = $this->usernameProblem($username, $user)) {
            throw ValidationException::withMessages(['username' => $problem]);
        }

        $oldAvatar = $user->avatar;
        $newAvatar = $oldAvatar;

        if ($request->boolean('remove_avatar')) {
            $newAvatar = null;
        } elseif ($request->exists('avatar')) {
            $sent = trim((string) $request->input('avatar'));
            if ($sent === '') {
                $newAvatar = null;
            } elseif ($sent !== $oldAvatar) {
                if (! Uploads::isOwnedUpload($sent, 'avatars', $user->id)) {
                    throw ValidationException::withMessages(['avatar' => 'Please upload the photo again.']);
                }
                $newAvatar = $sent;
            }
        }

        $user->forceFill([
            'name' => trim($data['name']),
            'username' => $username,
            'bio' => filled($data['bio'] ?? null) ? trim($data['bio']) : null,
            'avatar' => $newAvatar,
        ])->save();

        if ($oldAvatar !== $newAvatar) {
            Uploads::delete($oldAvatar);
        }

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $user->fresh()->toAccountArray(),
        ]);
    }

    public function password(Request $request): JsonResponse
    {
        $user = $request->user();
        $hadPassword = $user->hasPassword();

        $request->validate([
            'current_password' => $hadPassword ? ['required', 'string'] : ['nullable'],
            'new_password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'new_password.confirmed' => 'The new passwords do not match.',
        ], ['new_password' => 'new password']);

        if ($hadPassword && ! Hash::check((string) $request->input('current_password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is incorrect.']);
        }
        if ($hadPassword && Hash::check((string) $request->input('new_password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages(['new_password' => 'Choose a password different from your current one.']);
        }

        // New password + new "remember me" token: other devices and API tokens are signed out.
        $user->forceFill([
            'password' => $request->input('new_password'),
            'remember_token' => Str::random(60),
        ])->save();
        $user->tokens()->delete();

        if ($request->hasSession()) {
            $guard = Auth::guard('web');
            $remember = $request->cookies->has($guard->getRecallerName());
            $request->session()->migrate(true);
            $guard->login($user, $remember);
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return response()->json([
            'message' => $hadPassword ? 'Password updated. Other devices have been signed out.' : 'Password set. You can now also log in with your email or username and this password.',
            'user' => $user->fresh()->toAccountArray(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->is_admin) {
            abort(403, 'Admin accounts cannot be deleted from here. Ask another admin to remove the account.');
        }

        $request->validate([
            'confirm' => ['required', 'in:DELETE'],
            'password' => $user->hasPassword() ? ['required', 'string'] : ['nullable'],
        ], [
            'confirm.in' => 'Type DELETE in capital letters to confirm.',
            'confirm.required' => 'Type DELETE in capital letters to confirm.',
        ]);

        if ($user->hasPassword() && ! Hash::check((string) $request->input('password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages(['password' => 'Your password is incorrect.']);
        }

        $id = $user->id;

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->notifications()->delete();
            // Stories, chapters, favourites, follows, ratings and comments go with the account (foreign keys cascade).
            $user->delete();
        });

        // Files: profile picture, story covers and chapter pictures this user uploaded ("{id}_....").
        Uploads::delete($user->avatar);
        Uploads::deleteOwnedBy($id);
        $disk = Storage::disk('public'); // older uploads saved before public/uploads
        foreach (['stories', 'chapters', 'avatars'] as $folder) {
            foreach ($disk->files($folder) as $path) {
                if (str_starts_with(basename($path), $id.'_')) {
                    $disk->delete($path);
                }
            }
        }

        DB::table(config('session.table', 'sessions'))->where('user_id', $id)->delete();

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('success', 'Your account has been deleted. Thank you for reading with us.');
        }

        return response()->json(['message' => 'Your account has been deleted.', 'redirect' => route('home')]);
    }

    private function usernameProblem(string $username, User $user): ?string
    {
        if ($username === $user->username) {
            return null; // unchanged (older usernames may contain "-")
        }
        if (! preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            return 'Use 3–30 letters, numbers or underscores (no spaces).';
        }
        $taken = User::whereRaw('LOWER(username) = ?', [Str::lower($username)])->where('id', '!=', $user->id)->exists();

        return $taken ? 'That username is already taken.' : null;
    }

}
