<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->user()?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $guard = Auth::guard('admin');
        $ok = $guard->attempt(['username' => $data['username'], 'password' => $data['password']], $request->boolean('remember'));

        if (! $ok || ! $guard->user()->is_admin || $guard->user()->isBanned()) {
            $guard->logout();

            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'These admin credentials are not valid.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        // Only end the admin session; a reader/author session in the same browser stays signed in.
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'You have signed out of the admin panel.');
    }
}
