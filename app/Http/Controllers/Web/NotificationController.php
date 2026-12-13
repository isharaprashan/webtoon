<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\CommunityController;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('profile.notifications', [
            'notifications' => $notifications,
            'textFor' => fn ($n) => CommunityController::notificationText($n->data),
        ]);
    }

    /** Mark one notification read and go to the story or chapter it points to. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        $url = $notification->data['url'] ?? '/';

        return redirect(str_starts_with($url, '/') ? $url : '/');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
