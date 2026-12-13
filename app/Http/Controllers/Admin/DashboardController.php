<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\SiteVisit;
use App\Models\Story;
use App\Models\StoryRating;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'metrics' => $this->metrics(),
            'daily' => $this->dailyVisits(14),
            'latestUsers' => User::latest()->take(6)->get(),
            'latestStories' => Story::with('author:id,name,username,is_verified')->latest()->take(6)->get(),
            'latestComments' => Comment::with(['user:id,name,username', 'story:id,slug,title'])->latest()->take(6)->get(),
            'topStories' => Story::published()->with('author:id,name,username,is_verified')->orderByDesc('views_count')->take(6)->get(),
            'topPages' => SiteVisit::select('path', DB::raw('count(*) as total'))
                ->where('visited_on', '>=', now()->subDays(29)->toDateString())
                ->groupBy('path')->orderByDesc('total')->take(6)->get(),
        ]);
    }

    /** JSON for the dashboard (also usable by external tools while signed in as admin). */
    public function stats(): JsonResponse
    {
        return response()->json(['metrics' => $this->metrics(), 'daily' => $this->dailyVisits(30)]);
    }

    private function metrics(): array
    {
        $today = now()->toDateString();

        return [
            'visits_total' => SiteVisit::count(),
            'visitors_unique' => SiteVisit::distinct()->count('visitor_hash'),
            'visits_today' => SiteVisit::where('visited_on', $today)->count(),
            'visitors_today' => SiteVisit::where('visited_on', $today)->distinct()->count('visitor_hash'),
            'story_views' => (int) Story::sum('views_count'),
            'chapter_views' => (int) Chapter::sum('views_count'),
            'users' => User::where('is_admin', false)->count(),
            'authors' => User::where('is_author', true)->count(),
            'verified_authors' => User::where('is_author', true)->where('is_verified', true)->count(),
            'banned' => User::where('status', 'banned')->count(),
            'new_users_week' => User::where('is_admin', false)->where('created_at', '>=', now()->subDays(7))->count(),
            'stories' => Story::count(),
            'stories_published' => Story::published()->count(),
            'chapters' => Chapter::count(),
            'chapters_published' => Chapter::where('status', 'published')->count(),
            'comments' => Comment::count(),
            'ratings' => StoryRating::count(),
            'average_rating' => round((float) StoryRating::avg('rating'), 1),
        ];
    }

    /** Page views and unique visitors per day for the last $days days (zero-filled). */
    private function dailyVisits(int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = SiteVisit::where('visited_on', '>=', $from->toDateString())
            ->select('visited_on', DB::raw('count(*) as views'), DB::raw('count(distinct visitor_hash) as visitors'))
            ->groupBy('visited_on')->get()
            ->keyBy(fn ($r) => Carbon::parse($r->visited_on)->toDateString());

        return collect(range(0, $days - 1))->map(function ($i) use ($from, $rows) {
            $date = $from->copy()->addDays($i);
            $row = $rows[$date->toDateString()] ?? null;

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('M j'),
                'short' => $date->format('j'),
                'views' => (int) ($row->views ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
            ];
        })->all();
    }
}
