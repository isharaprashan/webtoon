<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out a reader whose account an admin has banned. */
class BlockBannedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user()
            ?? ($request->bearerToken() ? Auth::guard('sanctum')->user() : null);

        if ($user && $user->isBanned()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This account has been suspended.'], 403);
            }

            return redirect()->route('login')->with('error', 'This account has been suspended. Please contact the site team.');
        }

        return $next($request);
    }
}
