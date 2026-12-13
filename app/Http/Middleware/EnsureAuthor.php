<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Writer Studio and publishing APIs are for users who joined as an author. */
class EnsureAuthor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_author) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Join as an author on your profile to publish stories.'], 403);
            }

            return redirect()->route('profile', ['join' => 1])
                ->with('error', 'Join as an author first to unlock the Writer Studio.');
        }

        return $next($request);
    }
}
