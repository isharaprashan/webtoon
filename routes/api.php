<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\CommunityController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\StoryController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/categories', [StoryController::class, 'categories']);
Route::get('/genres', [StoryController::class, 'genres']);
Route::get('/stories', [StoryController::class, 'index']);
Route::get('/stories/{story}', [StoryController::class, 'show']);
Route::get('/stories/{story}/chapters/{chapter}', [ChapterController::class, 'show']);
Route::get('/stories/{story}/comments', [CommunityController::class, 'comments']);
// One upload endpoint for every image (avatars, covers, chapters, site). Who may use which
// folder is checked in the controller; admins upload site images with their /admin session.
Route::post('/upload-image', [UploadController::class, 'store'])->middleware('throttle:40,1');

Route::get('/chapters/docx-template', [ChapterController::class, 'docxTemplate'])->middleware('throttle:20,1');

// Logged-in users: bearer token, or the web session cookie (Sanctum stateful API)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Account settings (readers and authors)
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/profile/username-check', [ProfileController::class, 'checkUsername'])->middleware('throttle:60,1');
    Route::post('/profile/update', [ProfileController::class, 'update'])->middleware('throttle:20,1');
    Route::post('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1');
    Route::delete('/profile/delete', [ProfileController::class, 'destroy'])->middleware('throttle:5,1');

    // Reader features: library, follows, ratings, comments, notifications
    Route::post('/stories/{story}/favorite', [CommunityController::class, 'toggleFavorite']);
    Route::post('/authors/{author:username}/follow', [CommunityController::class, 'toggleFollow']);
    Route::post('/stories/{story}/rating', [CommunityController::class, 'rate'])->middleware('throttle:30,1');
    Route::post('/stories/{story}/comments', [CommunityController::class, 'storeComment'])->middleware('throttle:10,1');
    Route::delete('/comments/{comment}', [CommunityController::class, 'destroyComment']);
    Route::get('/notifications', [CommunityController::class, 'notifications']);
    Route::post('/notifications/read-all', [CommunityController::class, 'markAllRead']);
});

// Author Mode only: writing and publishing
Route::middleware(['auth:sanctum', 'author'])->group(function () {
    Route::get('/my/stories', [StoryController::class, 'mine']);

    Route::post('/stories', [StoryController::class, 'store']);
    Route::match(['put', 'patch', 'post'], '/stories/{story}', [StoryController::class, 'update']);
    Route::delete('/stories/{story}', [StoryController::class, 'destroy']);

    Route::post('/chapters/import-docx', [ChapterController::class, 'importDocx'])->middleware('throttle:10,1');

    Route::post('/stories/{story}/chapters', [ChapterController::class, 'store']);
    Route::match(['put', 'patch'], '/stories/{story}/chapters/{chapter}', [ChapterController::class, 'update']);
    Route::delete('/stories/{story}/chapters/{chapter}', [ChapterController::class, 'destroy']);
});
