<?php

namespace App\Services;

use App\Events\NotificationSent;
use App\Models\Notifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send notification to multiple users
     *
     * @param array $userIds
     * @param string $type
     * @param string $title
     * @param string $message
     * @param array $data
     * @return bool
     */

    public function sendNotificationToMultipleUsers(array $userIds, string $type, string $title, string $message, $action = null)
    {
        try {
            DB::beginTransaction();
            $notifications = [];
            $now = now();

            foreach ($userIds as $id) {
                $notifications[] = [
                    'user_id' => $id,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'action' => $action,
                    'created_at' => $now,
                    'updated_at' => $now
                ];
            }

            // Bulk insert notifications
            Notifications::insert($notifications);

            $insertedNotifications = Notifications::where('created_at', $now)
                ->whereIn('user_id', $userIds)
                ->where('type', $type)->get();

            foreach ($insertedNotifications as $notification) {
                broadcast(new NotificationSent($notification));
            }


            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Notification sending failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send notification to a single user
     *
     * @param int $userId
     * @param string $type
     * @param string $title
     * @param string $message
     * @param array $data
     * @return bool
     */
    public function sendNotificationToUser(int $userId, string $type, string $title, string $message, $action = null)
    {
        return $this->sendNotificationToMultipleUsers([$userId], $type, $title, $message, $action);
    }


    /**
     * Get unread notifications for a user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUnreadNotifications(int $userId)
    {
        return Notifications::where('user_id', $userId)
            ->unread()
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Mark notification as read
     *
     * @param int $notificationId
     * @param int $userId
     * @return bool
     */
    public function markAsRead(int $notificationId): bool
    {
        $notification = Notifications::find($notificationId);

        // if ($notification->user_id !== $userId) {
        //     return false;
        // }

        $notification->read_at = now();
        $saved = $notification->save();

        return $saved;
    }

    /**
     * Mark all notifications as read for a user
     *
     * @param int $userId
     * @return bool
     */
    public function markAllAsRead(int $userId): bool
    {
        return Notifications::where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
