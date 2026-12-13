<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Comment::with(['user:id,name,username,status', 'story:id,slug,title']);

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('body', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
                ->orWhereHas('story', fn ($s) => $s->where('title', 'like', "%{$q}%")));
        }

        return view('admin.comments', ['comments' => $query->latest()->paginate(25)->withQueryString()]);
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('success', 'Comment removed.');
    }
}
