<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        // ?return=/stories/... (from "Log in to rate / save / follow") brings the reader back afterwards.
        $return = (string) $request->query('return');
        if (str_starts_with($return, '/') && ! str_starts_with($return, '//')) {
            $request->session()->put('url.intended', url($return));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $remember = $request->boolean('remember');

        if (! Auth::attempt([$field => $credentials['login'], 'password' => $credentials['password']], $remember)) {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'These credentials do not match our records.']);
        }

        if (Auth::user()->isBanned()) {
            Auth::logout();

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'This account has been suspended. Please contact the site team.']);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        return redirect()->intended($user->is_author ? route('writer.dashboard') : route('home'))
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['username.regex' => 'Usernames can only use letters, numbers and underscores.']);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profile')
            ->with('success', 'Welcome to ToonLanka! Save stories to your library, follow authors, or join as an author to start writing.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been logged out.');
    }
}
