<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationsController extends Controller
{
    public function fetchNotifications(Request $request)
    {
        // Determine the number of notifications per page
        $perPage = $request->input('per_page', 5); // Default to 5 if not provided

        // Fetch paginated notifications for the authenticated user
        $notifications = Auth::user()
            ->notifications()
            ->latest()
            ->paginate($perPage);

        return response()->json($notifications);
    }

    public function markAsRead(Request $request)
    {
        $notification = Auth::user()
            ->notifications()
            ->where('id', $request->input('notification_id'))
            ->first();

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['message' => 'Notification marked as read']);
    }

    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->each->markAsRead();

        return response()->json(['message' => 'All notifications marked as read']);
    }
}
