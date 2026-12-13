<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\AuthorController;
use App\Http\Controllers\Web\GoogleAuthController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\StoryBrowseController;
use App\Http\Controllers\Web\WriterChapterController;
use App\Http\Controllers\Web\WriterStoryController;
use Illuminate\Support\Facades\Route;

// Public Reading & Discovery
Route::get('/', [StoryBrowseController::class, 'home'])->name('home');
Route::get('/browse', [StoryBrowseController::class, 'browse'])->name('stories.browse');
Route::get('/stories/{story}', [StoryBrowseController::class, 'show'])->name('stories.show');
Route::get('/stories/{story}/chapters/{chapter}', [StoryBrowseController::class, 'readChapter'])->name('chapters.show');
Route::get('/authors/{user:username}', [AuthorController::class, 'show'])->name('authors.show');

// Guest Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');

    // Sign in with Google (Socialite, session login like the forms above)
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Logged-in readers: profile, library, notifications, "Join as an Author"
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/settings', [ProfileController::class, 'settings'])->name('profile.settings');
    Route::post('/profile/author', [ProfileController::class, 'becomeAuthor'])->middleware('throttle:10,1')->name('profile.become-author');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
});

// Writer Studio (Author Mode)
Route::middleware(['auth', 'author'])->prefix('writer')->name('writer.')->group(function () {
    Route::get('/', [WriterStoryController::class, 'dashboard'])->name('dashboard');
    Route::get('/stories/create', [WriterStoryController::class, 'create'])->name('stories.create');
    Route::get('/stories/{story}/edit', [WriterStoryController::class, 'edit'])->name('stories.edit');
    Route::delete('/stories/{story}', [WriterStoryController::class, 'destroy'])->name('stories.destroy');

    Route::get('/stories/{story}/chapters/create', [WriterChapterController::class, 'create'])->name('chapters.create');
    Route::get('/stories/{story}/chapters/{chapter}/edit', [WriterChapterController::class, 'edit'])->name('chapters.edit');
    Route::delete('/stories/{story}/chapters/{chapter}', [WriterChapterController::class, 'destroy'])->name('chapters.destroy');
});

// Admin panel (separate `admin` session guard)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/api/stats', [Admin\DashboardController::class, 'stats'])->name('stats');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/status', [Admin\UserController::class, 'toggleStatus'])->name('users.status');
        Route::patch('/users/{user}/verify', [Admin\UserController::class, 'toggleVerified'])->name('users.verify');
        Route::patch('/users/{user}/author', [Admin\UserController::class, 'toggleAuthor'])->name('users.author');

        Route::get('/stories', [Admin\StoryController::class, 'index'])->name('stories.index');
        Route::patch('/stories/{story}/feature', [Admin\StoryController::class, 'toggleFeatured'])->name('stories.feature');
        Route::patch('/stories/{story}/status', [Admin\StoryController::class, 'toggleStatus'])->name('stories.status');
        Route::delete('/stories/{story}', [Admin\StoryController::class, 'destroy'])->name('stories.destroy');

        Route::get('/genres', [Admin\GenreController::class, 'index'])->name('genres.index');
        Route::post('/genres', [Admin\GenreController::class, 'store'])->name('genres.store');
        Route::patch('/genres/{category}', [Admin\GenreController::class, 'update'])->name('genres.update');
        Route::delete('/genres/{category}', [Admin\GenreController::class, 'destroy'])->name('genres.destroy');

        Route::get('/comments', [Admin\CommentController::class, 'index'])->name('comments.index');
        Route::delete('/comments/{comment}', [Admin\CommentController::class, 'destroy'])->name('comments.destroy');

        Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings');
        Route::post('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/password', [Admin\SettingsController::class, 'password'])->name('settings.password');
    });
});
