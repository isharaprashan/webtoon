<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Logs public page views for the admin dashboard. Stores a salted hash of IP + browser
 * (never the raw IP) so unique visitors can be counted per day.
 */
class TrackVisit
{
    private const BOTS = '/bot|crawl|spider|slurp|curl|wget|python|httpclient|headless|preview/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET')
            && $response->getStatusCode() === 200
            && ! $request->ajax() && ! $request->expectsJson()
            && ! $request->is('admin', 'admin/*', 'api/*', 'notifications/*', 'up')
            && ! preg_match(self::BOTS, (string) $request->userAgent())
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            try {
                SiteVisit::create([
                    'visitor_hash' => hash('sha256', config('app.key').'|'.$request->ip().'|'.$request->userAgent()),
                    'user_id' => $request->user()?->id,
                    'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
                    'visited_on' => now()->toDateString(),
                ]);
            } catch (Throwable) {
                // Analytics must never break a page.
            }
        }

        return $response;
    }
}
