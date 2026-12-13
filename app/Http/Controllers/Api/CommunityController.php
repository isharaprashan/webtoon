<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Story;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Favorites, follows, ratings, comments and notifications for logged-in readers. */
class CommunityController extends Controller
{
    public function toggleFavorite(Request $request, Story $story): JsonResponse
    {
        $this->ensurePublished($story);
        $result = $request->user()->favorites()->toggle($story->id);
        $favorited = ! empty($result['attached']);

        return response()->json([
            'active' => $favorited,
            'count' => $story->favoritedBy()->count(),
            'message' => $favorited ? 'Saved to your library.' : 'Removed from your library.',
        ]);
    }

    public function toggleFollow(Request $request, User $author): JsonResponse
    {
        $user = $request->user();
        abort_unless($author->is_author, 404);
        abort_if($author->id === $user->id, 422, 'You cannot follow yourself.');

        $result = $user->following()->toggle($author->id);
        $following = ! empty($result['attached']);

        return response()->json([
            'active' => $following,
            'count' => $author->followers()->count(),
            'message' => $following
                ? "You're following {$author->name}. We'll notify you about new stories and chapters."
                : "You unfollowed {$author->name}.",
        ]);
    }

    public function rate(Request $request, Story $story): JsonResponse
    {
        $this->ensurePublished($story);
        abort_if($story->user_id === $request->user()->id, 422, 'Authors cannot rate their own stories.');

        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);
        $story->ratings()->updateOrCreate(['user_id' => $request->user()->id], ['rating' => $data['rating']]);

        return response()->json([
            'summary' => $story->ratingSummary(),
            'my_rating' => $data['rating'],
            'message' => 'Thanks for rating this story!',
        ]);
    }

    /** Public: paginated comments, newest first. */
    public function comments(Request $request, Story $story): JsonResponse
    {
        $this->ensurePublished($story, $request->user());
        $page = $story->comments()->with('user:id,name,username,avatar,is_verified,is_author')->latest()->paginate(10);
        $ratings = $story->ratings()->whereIn('user_id', $page->pluck('user_id'))->pluck('rating', 'user_id');

        return response()->json([
            'data' => $page->getCollection()->map(fn (Comment $c) => $c->toPublicArray($ratings[$c->user_id] ?? null, $request->user()))->all(),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
            'total' => $page->total(),
        ]);
    }

    public function storeComment(Request $request, Story $story): JsonResponse
    {
        $this->ensurePublished($story);
        $user = $request->user();

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ]);

        if (! empty($data['rating']) && $story->user_id !== $user->id) {
            $story->ratings()->updateOrCreate(['user_id' => $user->id], ['rating' => $data['rating']]);
        }

        $comment = $story->comments()->create(['user_id' => $user->id, 'body' => trim(strip_tags($data['body']))]);
        $comment->setRelation('user', $user);
        $rating = $story->ratings()->where('user_id', $user->id)->value('rating');

        return response()->json([
            'comment' => $comment->toPublicArray($rating, $user),
            'summary' => $story->ratingSummary(),
            'my_rating' => $rating,
            'message' => 'Your comment is posted.',
        ], 201);
    }

    public function destroyComment(Request $request, Comment $comment): JsonResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 403);
        $comment->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }

    /** Latest notifications for the navbar bell. */
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->take(8)->get()->map(fn ($n) => [
                'id' => $n->id,
                'text' => self::notificationText($n->data),
                'url' => route('notifications.open', $n->id),
                'read' => (bool) $n->read_at,
                'time' => $n->created_at->diffForHumans(),
            ])->all(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['unread' => 0]);
    }

    public static function notificationText(array $data): string
    {
        $author = $data['author_name'] ?? 'An author you follow';

        return ($data['kind'] ?? '') === 'chapter'
            ? "{$author} published Chapter {$data['chapter_number']} of “{$data['story_title']}”"
            : "{$author} published a new story: “{$data['story_title']}”";
    }

    private function ensurePublished(Story $story, ?User $viewer = null): void
    {
        abort_if($story->status !== 'published' && $story->user_id !== $viewer?->id, 404);
    }
}
