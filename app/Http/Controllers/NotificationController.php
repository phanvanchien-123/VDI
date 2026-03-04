<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class NotificationController extends Controller
{
    /**
     * Get paginated notifications for the authenticated user.
     */
    public function index(Request $request)
    {
        $perPage = 5;
        $page = $request->get('page', 1);
        
        $notifications = Auth::user()
            ->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
        
        // Transform notifications for frontend
        $transformedNotifications = $notifications->map(function ($notification) {
            return [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? 'Thông báo',
                'message' => $notification->data['message'] ?? '',
                'type' => $notification->data['type'] ?? 'info',
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at->toISOString(),
            ];
        });
        
        return response()->json([
            'notifications' => $transformedNotifications,
            'has_more' => $notifications->hasMorePages(),
            'current_page' => $notifications->currentPage(),
            'total' => $notifications->total(),
        ]);
    }
    
    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, string $notificationId)
    {
        $notification = Auth::user()
            ->notifications()
            ->findOrFail($notificationId);
            
        $notification->markAsRead();

        return response()->json(['success' => true]);
    }
    
    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request)
    {
        Auth::user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }
    
    /**
     * Get notification count for the authenticated user.
     */
    public function count()
    {
        $unreadCount = Auth::user()->unreadNotifications()->count();
        
        return response()->json(['count' => $unreadCount]);
    }
}
