<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function show(Request $request, User $user): View
    {
        abort_unless($user->is_author && ! $user->isBanned(), 404);

        $stories = $user->stories()->published()
            ->with('author:id,name,username,avatar,is_verified')
            ->withCount('publishedChapters as chapters_count')
            ->latest('updated_at')
            ->get();

        return view('authors.show', [
            'author' => $user,
            'stories' => $stories,
            'followerCount' => $user->followers()->count(),
            'isFollowing' => (bool) $request->user()?->following()->whereKey($user->id)->exists(),
            'totalViews' => $stories->sum('views_count'),
        ]);
    }
}
