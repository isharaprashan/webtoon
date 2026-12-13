<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            'library' => $user->favorites()
                ->with('author:id,name,username,avatar,is_verified')
                ->withCount('publishedChapters as chapters_count')
                ->published()
                ->latest('favorites.created_at')
                ->get(),
            'following' => $user->following()->withCount(['followers', 'stories' => fn ($q) => $q->published()])->get(),
            'storyCount' => $user->stories()->count(),
            'followerCount' => $user->followers()->count(),
            'openJoin' => $request->boolean('join') || $request->session()->has('errors'),
        ]);
    }

    /** Account Settings (React island: profile details, password, delete account). */
    public function settings(Request $request): View
    {
        return view('profile.settings', [
            'props' => [
                'user' => $request->user()->toAccountArray(),
                'urls' => ['api' => url('/api'), 'home' => route('home'), 'profile' => route('profile')],
            ],
        ]);
    }

    /** "Join as an Author": upgrade the reader account and unlock the Writer Studio. */
    public function becomeAuthor(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->is_author) {
            return redirect()->route('writer.dashboard');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'bio' => ['nullable', 'string', 'max:500'],
            'primary_language' => ['required', 'in:'.implode(',', array_keys(User::LANGUAGE_LABELS))],
            'social_link' => ['nullable', 'url:http,https', 'max:255'],
        ], [], ['name' => 'pen name', 'primary_language' => 'primary writing language']);

        $user->becomeAuthor($data);

        return redirect()->route('writer.dashboard')
            ->with('success', "Welcome to Author Mode, {$user->name}! Create your first story to get started.");
    }
}
