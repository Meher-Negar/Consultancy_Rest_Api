<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\NotificationService;
use App\Helpers\ResponseHelper;
use App\Models\Notifications;

class NotificationsController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Get user's notifications
     */
    public function get_user_notifications(Request $request)
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return ResponseHelper::success(
            message: 'Notifications fetched successfully',
            status: 200,
            data: $notifications
        );
    }


    public function mark_as_read(Request $request, int $notificationId)
    {
        $user = $request->user();

        $success = $this->notificationService->markAsRead($notificationId);

        if ($success) {
            return ResponseHelper::success(
                message: 'Notification marked as read successfully',
                status: 200,
                data: null
            );
        } else {
            return ResponseHelper::error(
                message: 'Failed to mark notification as read',
                status: 500,
                error: 'Failed to mark notification as read'
            );
        }
    }

    public function get_unread_count(Request $request)
    {
        $user = $request->user();
        $count = Notifications::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return ResponseHelper::success(
            message: 'Unread notification count fetched successfully',
            status: 200,
            data: [
                'count' => $count
            ]
        );
    }


    public function mark_all_as_read(Request $request)
    {
        $user = $request->user();
        $success = $this->notificationService->markAllAsRead($user->id);

        if ($success) {
            return ResponseHelper::success(
                message: 'All notifications marked as read successfully',
                status: 200,
                data: null
            );
        } else {
            return ResponseHelper::error(
                message: 'Failed to mark all notifications as read',
                status: 500,
                error: 'Failed to mark all notifications as read'
            );
        }
    }

    public function create_test_notification(Request $request)
    {
        try {
            $user = request()->user();
            $this->notificationService->sendNotificationToUser(
                userId: $user->id,
                type: 'warning',
                title: 'Test Notification',
                message: 'This is a test notification',
                action: null
            );

            return ResponseHelper::success(
                message: 'Test notification created successfully',
                status: 200,
                data: null
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Failed to create test notification',
                status: 500,
                error: $th->getMessage()
            );
        }
    }

    /**
     * Handle notification test form submission
     */
    public function testSend(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'message' => 'required|string',
        ]);

        $success = $this->notificationService->sendNotificationToUser(
            $validated['user_id'],
            'info',
            'Test Notification',
            $validated['message'],
            null
        );

        if ($success) {
            return redirect()->route('notification.test')->with('status', 'Notification sent successfully!');
        } else {
            return redirect()->route('notification.test')->withErrors(['Failed to send notification.']);
        }
    }
}
