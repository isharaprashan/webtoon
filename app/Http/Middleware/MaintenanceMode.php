<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** When the admin switches on Maintenance Mode, the public site shows a holding page (admins still see everything). */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteSetting::current()->maintenance
            || $request->is('admin', 'admin/*', 'up')
            || Auth::guard('admin')->user()?->is_admin) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'The site is under maintenance. Please try again soon.'], 503);
        }

        return response()->view('maintenance', [], 503)->header('Retry-After', '3600');
    }
}
