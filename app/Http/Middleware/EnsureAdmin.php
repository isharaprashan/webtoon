<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /admin. Admins sign in through /admin/login on the separate `admin` session guard,
 * so an admin session is independent of any reader/author session in the same browser.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin || ! $admin->is_admin || $admin->isBanned()) {
            if ($admin) {
                Auth::guard('admin')->logout();
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Admin authentication required.'], 401);
            }

            return redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}
