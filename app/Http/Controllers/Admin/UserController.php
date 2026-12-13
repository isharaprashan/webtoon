<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->withCount(['stories', 'followers']);

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%"));
        }

        match ($request->query('role')) {
            'authors' => $query->where('is_author', true),
            'readers' => $query->where('is_author', false)->where('is_admin', false),
            'verified' => $query->where('is_verified', true),
            'banned' => $query->where('status', 'banned'),
            'admins' => $query->where('is_admin', true),
            default => null,
        };

        return view('admin.users', ['users' => $query->latest()->paginate(20)->withQueryString()]);
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 422, 'Admin accounts cannot be banned here.');
        $user->forceFill(['status' => $user->isBanned() ? 'active' : 'banned'])->save();

        return back()->with('success', $user->isBanned() ? "@{$user->username} is banned and can no longer sign in." : "@{$user->username} is active again.");
    }

    public function toggleVerified(User $user): RedirectResponse
    {
        abort_unless($user->is_author, 422, 'Only authors can be verified.');
        $user->forceFill(['is_verified' => ! $user->is_verified])->save();

        return back()->with('success', $user->is_verified ? "{$user->name} now has the verified badge." : "Removed the verified badge from {$user->name}.");
    }

    public function toggleAuthor(User $user): RedirectResponse
    {
        $user->forceFill([
            'is_author' => ! $user->is_author,
            'author_since' => $user->author_since ?? now(),
            'is_verified' => $user->is_author ? false : $user->is_verified,
        ])->save();

        return back()->with('success', $user->is_author ? "Author Mode enabled for @{$user->username}." : "Author Mode removed from @{$user->username}.");
    }
}
