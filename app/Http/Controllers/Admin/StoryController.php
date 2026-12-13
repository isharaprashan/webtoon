<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Story;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Story::with(['author:id,name,username,is_verified', 'category:id,name'])
            ->withCount(['chapters', 'comments', 'ratings'])
            ->withAvg('ratings', 'rating');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('title_en', 'like', "%{$q}%")
                ->orWhere('title_si', 'like', "%{$q}%")
                ->orWhereHas('author', fn ($a) => $a->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%")));
        }

        match ($request->query('filter')) {
            'published' => $query->where('status', 'published'),
            'draft' => $query->where('status', 'draft'),
            'featured' => $query->where('is_featured', true),
            default => null,
        };

        if ($genre = $request->query('genre')) {
            $query->where('category_id', $genre);
        }

        return view('admin.stories', [
            'stories' => $query->latest('updated_at')->paginate(20)->withQueryString(),
            'categories' => Category::ordered(),
        ]);
    }

    public function toggleFeatured(Story $story): RedirectResponse
    {
        abort_if(! $story->is_featured && $story->status !== 'published', 422, 'Only published stories can be featured.');
        $story->forceFill(['is_featured' => ! $story->is_featured])->saveQuietly();

        return back()->with('success', $story->is_featured ? "“{$story->title}” is now featured on the home page." : "“{$story->title}” is no longer featured.");
    }

    public function toggleStatus(Story $story): RedirectResponse
    {
        $publish = $story->status !== 'published';
        $story->status = $publish ? 'published' : 'draft';
        if (! $publish) {
            $story->is_featured = false;
        }
        $story->save();

        return back()->with('success', $publish ? "“{$story->title}” is published." : "“{$story->title}” was unpublished (moved to drafts).");
    }

    public function destroy(Story $story): RedirectResponse
    {
        $title = $story->title;
        $story->delete();

        return back()->with('success', "Deleted “{$title}” and its chapters.");
    }
}
